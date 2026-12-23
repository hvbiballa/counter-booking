<?php

namespace App\Controllers\My;

use App\Repositories\ActivityRepository;
use App\Repositories\CustomerRepository;

/**
 * Forgot password. Customers with an email get a link by email; everyone else asks us on
 * WhatsApp and staff send a one-time link from the customer's page.
 */
final class ForgotController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $sent = false;
        $phone = '';
        if (is_post()) {
            $phone = trim(post('phone'));
            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $recent = (int) ActivityRepository::resetRequestsFromIpSince($ip, date('Y-m-d H:i:s', strtotime('-1 hour')));
            if ($recent < 5 && phone_key($phone) !== '') {
                $c = CustomerRepository::findByAccountPhone(phone_key($phone));
                log_activity('customer.reset_request', 'Password link requested for ' . phone_key($phone), $c ? 'customer' : null, $c ? (int) $c['id'] : null, null, 'customer');
                // Only with APP_URL set: a link built from the request's Host header could point to another site.
                if ($c && valid_email($c['email']) && email_ready() && config('app_url') !== '') {
                    $link = customer_reset_link((int) $c['id'], CUSTOMER_RESET_HOURS_EMAIL);
                    email_customer($c['email'], 'password_reset', 'c' . $c['id'] . '-' . time(), 'Set a new password',
                        'Hi ' . first_name($c['full_name']) . ",\n\nOpen this link within 1 hour to set a new password:\n" . $link
                        . "\n\nIf you didn't ask for this, ignore this email.");
                }
            }
            $sent = true; // same answer either way, so nobody can test which numbers have accounts
        }
        $wa = setting('business_whatsapp');
        $title = 'Forgot password';
        view('my/forgot', get_defined_vars());
    }
}
