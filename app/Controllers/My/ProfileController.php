<?php

namespace App\Controllers\My;

use App\Repositories\CustomerRepository;
use UploadError;

/**
 * Customer profile: contact details, driving licence and password.
 * Name and IC/passport can only be changed by staff. A new licence resets the document check.
 */
final class ProfileController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $me = require_customer();
        $id = (int) $me['id'];
        $errors = [];
        $section = post('section');
        $form = ['phone' => $me['phone'], 'email' => (string) $me['email'], 'faculty' => (string) $me['faculty'],
                 'emergency_name' => (string) $me['emergency_name'], 'emergency_phone' => (string) $me['emergency_phone']];

        if (is_post() && $section === 'details') {
            foreach (array_keys($form) as $k) {
                $form[$k] = $k === 'faculty' && !setting_on('ask_faculty') ? $form[$k] : trim(post($k)); // hidden field: keep what's on file
            }
            $phoneChanged = phone_key($form['phone']) !== phone_key($me['phone']);
            if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $form['phone'])) {
                $errors[] = 'Enter a valid phone number.';
            } elseif ($phoneChanged && account_phone_taken($form['phone'], $id)) {
                $errors[] = 'Another account already uses this phone number.';
            }
            if ($phoneChanged && !password_verify(post('current_password'), $me['password_hash'])) {
                $errors[] = 'To change your phone number (your login), enter your current password.';
            }
            if ($form['email'] !== '' && !valid_email($form['email'])) {
                $errors[] = 'Enter a valid email address, or leave it empty.';
            }
            if ($form['emergency_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $form['emergency_phone'])) {
                $errors[] = 'Enter a valid emergency contact number, or leave it empty.';
            }
            if (!$errors) {
                CustomerRepository::updateProfile($form['phone'], phone_key($form['phone']), $form['email'] ?: null, $form['faculty'] ?: null, $form['emergency_name'] ?: null, $form['emergency_phone'] ?: null, $id);
                log_activity('customer.profile', $me['full_name'] . ' updated their details' . ($phoneChanged ? ' (new phone ' . $form['phone'] . ')' : ''), 'customer', $id, null, 'customer');
                flash('success', 'Details saved.' . ($phoneChanged ? ' Log in with ' . $form['phone'] . ' from now on.' : ''));
                redirect('my/profile.php');
            }
        } elseif (is_post() && $section === 'license') {
            $expiry = parse_date(post('license_expiry'));
            if (!$expiry || $expiry < today()) {
                $errors[] = 'Enter the expiry date of your current (valid) licence.';
            }
            $file = null;
            if (!$errors) {
                try {
                    $file = save_upload('license_file', 'customers', UPLOAD_TYPES_PROOF);
                    if (!$file) {
                        $errors[] = 'Upload a photo of your new licence.';
                    }
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
            }
            if (!$errors) {
                // New document: staff check the original again at the next pickup.
                CustomerRepository::replaceLicence($expiry, $file, $id);
                log_activity('customer.license', $me['full_name'] . ' uploaded a new licence (expires ' . format_date($expiry) . ')', 'customer', $id, null, 'customer');
                flash('success', 'Licence updated. Please bring the new licence at your next pickup so we can check it.');
                redirect('my/profile.php');
            }
        } elseif (is_post() && $section === 'password') {
            if (!password_verify(post('current_password'), $me['password_hash'])) {
                $errors[] = 'Your current password is not right.';
            } elseif ($perr = customer_password_error(post('password'), post('password2'), [phone_key($me['phone']), $me['id_number']])) {
                $errors[] = $perr;
            } else {
                customer_set_password($id, post('password'));
                customer_start_session($id); // stay logged in here; other devices are logged out
                log_activity('customer.password', $me['full_name'] . ' changed their password', 'customer', $id, null, 'customer');
                flash('success', 'Password changed. Other devices were logged out.');
                redirect('my/profile.php');
            }
        }

        $title = 'My profile';
        view('my/profile', get_defined_vars());
    }
}
