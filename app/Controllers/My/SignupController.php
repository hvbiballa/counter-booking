<?php

namespace App\Controllers\My;

use App\Repositories\ActivityRepository;
use App\Repositories\CustomerRepository;
use PDOException;
use UploadError;

/**
 * Create a customer account: details, documents and a password, once. After that, booking is
 * just choosing a time and a car. Email is optional. Staff check the original IC and licence at
 * the first pickup; after that, bookings from the account can be confirmed instantly (Settings).
 * Customers who booked before (counter or guest) prove it's them with phone + last 4 of their IC,
 * and their saved details become their account.
 */
final class SignupController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $next = safe_next(get('next', post('next')));
        if (current_customer()) {
            redirect($next);
        }

        $errors = [];
        $form = ['full_name' => '', 'id_type' => 'ic', 'id_number' => '', 'phone' => '', 'email' => '', 'license_expiry' => '',
                 'faculty' => '', 'emergency_name' => '', 'emergency_phone' => ''];
        $onFile = false; // IC already in our records (from a counter or guest booking)
        $fe  = []; // field => message, shown under the field
        $bad = function (string $field, string $msg) use (&$errors, &$fe): void {
            $errors[] = $msg;
            $fe[$field] = $msg;
        };

        // "Booked with us before?": phone + IC last 4 finds their record; kept in the session for 30 minutes.
        $lookupErr = null;
        $lookupPhone = '';
        if (is_post() && post('action') === 'lookup') {
            $lookupPhone = trim(post('lookup_phone'));
            [$found, $lookupErr] = returning_customer_lookup($lookupPhone, post('lookup_last4'));
            if ($found && $found['password_hash']) {
                $lookupErr = 'You already have an account. Log in with ' . $found['phone'] . ', or use "Forgot password".';
            } elseif ($found) {
                $_SESSION['signup_claim'] = ['id' => (int) $found['id'], 'at' => time()];
                log_activity('online.lookup', 'Returning customer started setting up an account (' . $found['full_name'] . ')', 'customer', (int) $found['id'], null, 'customer');
                redirect('my/signup.php' . ($next !== 'my/index.php' ? '?next=' . rawurlencode($next) : ''));
            }
        }
        if (is_post() && post('action') === 'forget') {
            unset($_SESSION['signup_claim']);
            redirect('my/signup.php');
        }
        $claim = null;
        if (!empty($_SESSION['signup_claim']) && $_SESSION['signup_claim']['at'] > time() - 1800) {
            $claim = CustomerRepository::findClaimable($_SESSION['signup_claim']['id']) ?: null;
        }

        if ($claim && is_post() && post('action') === 'claim') {
            // Knowing a phone number and 4 digits is not proof: staff confirm it, and the link goes to the number on file.
            $id = (int) $claim['id'];
            unset($_SESSION['signup_claim']);
            if (claim_request($id, substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45))) {
                log_activity('customer.claim', 'Asked for an online account: ' . $claim['full_name'] . ' (' . $claim['phone'] . ')', 'customer', $id, null, 'customer');
                telegram_alert('customer_claim', null, '👤 <b>Asks for an online account</b>' . "\n" . tg($claim['full_name']) . ', ' . tg($claim['phone'])
                    . "\n" . '<a href="' . tg(app_link('customers/view.php?id=' . $id)) . '">Approve or decline</a>');
            }
            flash('success', 'Thank you. We will send a link to set your password to the WhatsApp number we have on file. You can still book without an account meanwhile.');
            redirect('my/login.php');
        }

        if (!$claim && is_post() && post('action') === '') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim(post($k));
            }
            $form['id_type']   = $form['id_type'] === 'passport' ? 'passport' : 'ic';
            $form['id_number'] = strtoupper(preg_replace('/[\s-]+/', '', $form['id_number']));
            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

            if (post('website') !== '') { // honeypot
                abort(400, 'Something went wrong. Please try again.');
            }
            if ((int) ActivityRepository::signupsFromIpSince($ip, date('Y-m-d H:i:s', strtotime('-1 hour'))) >= 5) {
                $errors[] = 'Too many new accounts from this connection. Please try again later.';
            }
            if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 150) {
                $bad('full_name', 'Enter your full name as on your IC/passport.');
            }
            if ($form['id_type'] === 'ic' && !preg_match('/^\d{12}$/', $form['id_number'])) {
                $bad('id_number', 'IC number must be 12 digits.');
            } elseif ($form['id_type'] === 'passport' && !preg_match('/^[A-Z0-9]{5,20}$/', $form['id_number'])) {
                $bad('id_number', 'Enter a valid passport number.');
            }
            if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $form['phone'])) {
                $bad('phone', 'Enter a valid phone number (WhatsApp preferred).');
            } elseif (account_phone_taken($form['phone'])) {
                $bad('phone', 'An account already uses this phone number. Log in, or use "Forgot password".');
            }
            if ($form['email'] !== '' && !valid_email($form['email'])) {
                $bad('email', 'Enter a valid email address, or leave it empty.');
            }
            $expiry = parse_date($form['license_expiry']);
            if (!$expiry) {
                $bad('license_expiry', 'Enter your driving licence expiry date.');
            } elseif ($expiry < today()) {
                $bad('license_expiry', 'Your driving licence has expired. Renew it before booking.');
            }
            if ($form['emergency_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $form['emergency_phone'])) {
                $bad('emergency_phone', 'Enter a valid emergency contact number, or leave it empty.');
            }
            if ($perr = customer_password_error(post('password'), post('password2'), [phone_key($form['phone']), $form['id_number']])) {
                $bad('password', $perr);
            }
            if (!isset($_POST['accept_terms'])) {
                $bad('accept_terms', 'Please read and accept the terms of use.');
            }
            if (!$errors && $form['id_number'] !== '') {
                $existing = CustomerRepository::findAccountByIdNumber($form['id_number']);
                if ($existing && $existing['password_hash']) {
                    $bad('id_number', 'This IC/passport already has an account. Log in, or use "Forgot password".');
                } elseif ($existing) {
                    $onFile = true;
                    $errors[] = 'We already have your details from a previous rental. Use "Booked with us before?" above with your phone number and the last 4 digits of your IC, or message us for a set-up link.';
                }
            }

            $files = [];
            if (!$errors) {
                try {
                    $files['ic_file']      = save_upload('ic_file', 'customers', UPLOAD_TYPES_PROOF);
                    $files['license_file'] = save_upload('license_file', 'customers', UPLOAD_TYPES_PROOF);
                    if (!$files['ic_file'] || !$files['license_file']) {
                        $errors[] = 'Please upload a photo of your IC/passport and of your driving licence.';
                    }
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
                if ($errors) {
                    foreach ($files as $f) {
                        delete_upload($f);
                    }
                }
            }

            if (!$errors) {
                try {
                    CustomerRepository::insertAccount($form['full_name'], $form['id_type'], $form['id_number'], $form['phone'], $form['email'] ?: null, $form['emergency_name'] ?: null, $form['emergency_phone'] ?: null, $expiry, $form['faculty'] ?: null, $files['ic_file'], $files['license_file'], phone_key($form['phone']), password_hash(post('password'), PASSWORD_DEFAULT), now(), date('Y-m-d H:i:s', time() - 1));
                    $id = (int) db()->lastInsertId();
                } catch (PDOException $ex) {
                    foreach ($files as $f) {
                        delete_upload($f);
                    }
                    if ($ex->getCode() !== '23000') {
                        throw $ex;
                    }
                    $errors[] = 'This IC/passport or phone number is already registered. Log in, or contact us.';
                }
                if (!$errors) {
                    log_activity('customer.signup', 'New customer account: ' . $form['full_name'] . ' (' . $form['phone'] . ')', 'customer', $id, null, 'customer');
                    telegram_alert('customer_signup', 'c' . $id, '👤 <b>New customer account</b>' . "\n" . tg($form['full_name']) . ', ' . tg($form['phone'])
                        . "\n" . '<a href="' . tg(app_link('customers/view.php?id=' . $id)) . '">Open customer</a>');
                    customer_start_session($id);
                    flash('success', 'Welcome, ' . first_name($form['full_name']) . '! Your account is ready. Bring your original IC and licence at your first pickup.');
                    redirect($next === 'my/index.php' ? 'book.php' : $next);
                }
            }
        }

        $wa = setting('business_whatsapp');
        $title = 'Create an account';
        view('my/signup', get_defined_vars());
    }
}
