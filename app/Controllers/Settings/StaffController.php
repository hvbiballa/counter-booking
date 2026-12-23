<?php

namespace App\Controllers\Settings;

/**
 * The settings counter staff can change: the gap between rentals. Admins have it in their own settings page.
 */
final class StaffController
{
    public function __invoke(): void
    {
        $user = require_login();
        if (is_admin()) {
            redirect('settings/index.php?tab=rules');
        }

        $s = settings_all();
        $errors = [];
        if (is_post()) {
            $new = ['rental_gap_on' => isset($_POST['rental_gap_on']) ? '1' : '0', 'rental_gap_minutes' => trim(post('rental_gap_minutes'))];
            $min = to_uint($new['rental_gap_minutes']);
            if ($min === null || $min < 5 || $min > 720) {
                $errors[] = 'Gap between rentals must be a whole number between 5 and 720.';
            } else {
                $before = rental_gap_minutes();
                $new['rental_gap_minutes'] = (string) $min;
                foreach ($new as $k => $v) {
                    if ($s[$k] !== $v) {
                        set_setting($k, $v);
                    }
                }
                $after = rental_gap_minutes();
                if ($before !== $after) {
                    log_activity('settings.save', 'Changed the gap between rentals: ' . ($before ? gap_label($before) : 'off') . ' → ' . ($after ? gap_label($after) : 'off'));
                }
                flash('success', $after ? 'Saved. Cars are kept free for ' . gap_label($after) . ' between rentals.' : 'Saved. There is no gap between rentals.');
                redirect('settings/staff.php');
            }
            $s = $new + $s;
        }

        $title = 'Settings';
        view('settings/staff', get_defined_vars());
    }
}
