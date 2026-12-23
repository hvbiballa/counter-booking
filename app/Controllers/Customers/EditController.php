<?php

namespace App\Controllers\Customers;

use App\Repositories\CustomerRepository;
use UploadError;

/**
 * Create / edit a customer.
 * When opened from the booking form, "next" brings the user back to it with the new customer selected.
 */
final class EditController
{
    public function __invoke(): void
    {
        $user = require_login();

        $id     = (int) get('id');
        $isEdit = $id > 0;

        // Only allow returning to the booking form (prevents open redirects).
        $next = get('next');
        if (!preg_match('#^(bookings/form\.php|staff/bookings/new)(\?[A-Za-z0-9_=&%:.\-]*)?$#', $next)) {
            $next = '';
        }

        $cust = ['full_name' => '', 'id_type' => 'ic', 'id_number' => '', 'phone' => '', 'emergency_name' => '',
                 'emergency_phone' => '', 'license_expiry' => '', 'faculty' => '', 'notes' => '', 'email' => '', 'ic_file' => null, 'license_file' => null];
        if ($isEdit) {
            $cust = CustomerRepository::find($id);
            if (!$cust) {
                abort(404, 'Customer not found.');
            }
        }

        $errors = [];

        if (is_post()) {
            $cust['full_name']       = post('full_name');
            $cust['id_type']         = post('id_type') === 'passport' ? 'passport' : 'ic';
            $cust['id_number']       = strtoupper(preg_replace('/[\s-]+/', '', post('id_number')));
            $cust['phone']           = post('phone');
            $cust['emergency_name']  = post('emergency_name');
            $cust['emergency_phone'] = post('emergency_phone');
            $cust['license_expiry']  = post('license_expiry');
            $cust['faculty']         = post('faculty');
            $cust['email']           = trim(post('email'));
            $cust['notes']           = trim(str_replace("\r", '', post('notes')));

            if ($cust['full_name'] === '') {
                $errors[] = 'Full name is required.';
            }
            if ($cust['id_number'] === '') {
                $errors[] = 'IC / passport number is required.';
            } elseif ($cust['id_type'] === 'ic' && !preg_match('/^\d{12}$/', $cust['id_number'])) {
                $errors[] = 'IC number must be 12 digits.';
            } elseif ($dupe = CustomerRepository::otherWithIdNumber($cust['id_number'], $id)) {
                $errors[] = 'This IC / passport number already belongs to ' . $dupe['full_name'] . '.';
            }
            if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $cust['phone'])) {
                $errors[] = 'Enter a valid phone number.';
            }
            if ($cust['emergency_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $cust['emergency_phone'])) {
                $errors[] = 'Enter a valid emergency contact number, or leave it empty.';
            }
            if ($cust['email'] !== '' && !valid_email($cust['email'])) {
                $errors[] = 'Enter a valid email address, or leave it empty.';
            }
            // Optional copies of the IC/passport and licence.
            $newDocs = ['ic_file' => null, 'license_file' => null];
            if (!$errors) {
                try {
                    $newDocs['ic_file']      = save_upload('ic_upload', 'customers', UPLOAD_TYPES_PROOF);
                    $newDocs['license_file'] = save_upload('license_upload', 'customers', UPLOAD_TYPES_PROOF);
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
            }
            if (mb_strlen($cust['notes']) > 1000) {
                $errors[] = 'Notes must be 1,000 characters or fewer.';
            }
            $expiry = parse_date($cust['license_expiry']);
            if (!$expiry) {
                $errors[] = 'Enter the driving licence expiry date.';
            }

            if (!$errors) {
                $params = [$cust['full_name'], $cust['id_type'], $cust['id_number'], $cust['phone'],
                           $cust['emergency_name'] ?: null, $cust['emergency_phone'] ?: null, $expiry, $cust['faculty'] ?: null, $cust['notes'] !== '' ? $cust['notes'] : null,
                           $cust['email'] !== '' ? $cust['email'] : null, $newDocs['ic_file'] ?? $cust['ic_file'], $newDocs['license_file'] ?? $cust['license_file']];
                if ($isEdit) {
                    // New document copies or a different IC/passport number must be checked again.
                    $old = CustomerRepository::findIdentity($id);
                    // The phone is also the login of an online account: keep it unique and in step.
                    if ($old['password_hash'] && phone_key($old['phone']) !== phone_key($cust['phone'])) {
                        if (account_phone_taken($cust['phone'], $id)) {
                            flash('danger', 'Not saved: another customer account already logs in with ' . $cust['phone'] . '.');
                            redirect('customers/edit.php?id=' . $id);
                        }
                        CustomerRepository::setAccountPhone(phone_key($cust['phone']), $id);
                        flash('info', 'This customer now logs in with ' . $cust['phone'] . '.');
                    }
                    if ($old['docs_verified_at'] && ($newDocs['ic_file'] || $newDocs['license_file'] || $old['id_number'] !== $cust['id_number'])) {
                        CustomerRepository::clearVerification($id);
                        flash('info', 'The IC and licence need to be verified again (new copy or IC number).');
                    }
                    CustomerRepository::update(array_merge($params, [$id]));
                    log_activity('customer.edit', 'Edited customer ' . $cust['full_name'], 'customer', $id);
                    flash('success', 'Customer updated.');
                    redirect('customers/view.php?id=' . $id);
                }
                CustomerRepository::insert(array_merge($params, [$user['id']]));
                $newId = (int) db()->lastInsertId();
                log_activity('customer.create', 'Added customer ' . $cust['full_name'], 'customer', $newId);
                flash('success', 'Customer added.');
                if ($next !== '') {
                    redirect($next . (str_contains($next, '?') ? '&' : '?') . 'customer_id=' . $newId);
                }
                redirect('customers/view.php?id=' . $newId);
            }
        }

        $back  = $next !== '' ? $next : ($isEdit ? 'customers/view.php?id=' . $id : 'customers/index.php');
        $title = $isEdit ? 'Edit customer' : 'Add customer';
        view('customers/edit', get_defined_vars());
    }
}
