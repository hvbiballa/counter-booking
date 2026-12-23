<?php

namespace App\Controllers\Customers;

use App\Repositories\BookingRepository;
use App\Repositories\ChargeRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\PromotionRepository;
use App\Repositories\UserRepository;

/**
 * Customer page, laid out to read top-down: who they are and a one-line verdict, what needs attention now,
 * notes, numbers at a glance, their track record (good vs problems), personal details, staff feedback and bookings.
 * Money spent, discounts and promo codes are shown to admins only; what the customer owes is shown to everyone.
 */
final class ViewController
{
    public function __invoke(): void
    {
        require_login();
        $admin = is_admin();

        $id   = (int) get('id');
        $cust = CustomerRepository::find($id);
        if (!$cust) {
            abort(404, 'Customer not found.');
        }

        // One-time link for the customer to set (or reset) their online account password, sent on WhatsApp.
        if (is_post() && post('action') === 'account_link') {
            if (account_phone_taken($cust['phone'], $id)) {
                flash('danger', 'Another customer account already uses the phone ' . $cust['phone'] . '. Fix the phone number first.');
            } else {
                claim_close($id, 'approved', (int) current_user()['id']);
                $_SESSION['account_link'] = ['id' => $id, 'link' => customer_reset_link($id, CUSTOMER_RESET_HOURS_STAFF)];
                log_activity('customer.account_link', 'Made a set-password link for ' . $cust['full_name'], 'customer', $id);
            }
            redirect('customers/view.php?id=' . $id . '#account');
        }
        if (is_post() && post('action') === 'claim_decline') {
            if (claim_close($id, 'declined', (int) current_user()['id'])) {
                log_activity('customer.claim_declined', 'Declined the account request for ' . $cust['full_name'], 'customer', $id);
                flash('success', 'Request declined. Nothing was changed on the customer.');
            }
            redirect('customers/view.php?id=' . $id);
        }
        $claimWaiting = claim_pending_for($id);
        $accountLink = ($_SESSION['account_link']['id'] ?? 0) === $id ? $_SESSION['account_link']['link'] : null;
        unset($_SESSION['account_link']);

        // Mark the IC/passport and licence as verified (staff saw the originals), or remove that.
        if (is_post() && in_array(post('action'), ['verify', 'unverify'], true)) {
            $verify = post('action') === 'verify';
            CustomerRepository::setVerification($verify ? now() : null, $verify ? current_user()['id'] : null, $id);
            log_activity($verify ? 'customer.verified' : 'customer.unverified',
                ($verify ? 'Verified the IC and licence of ' : 'Removed the IC and licence verification of ') . $cust['full_name'], 'customer', $id);
            flash('success', $verify ? 'IC and licence marked as verified. Their online bookings can now be confirmed instantly.' : 'Verification removed.');
            redirect('customers/view.php?id=' . $id);
        }
        $verifiedBy = $cust['docs_verified_by'] ? UserRepository::name($cust['docs_verified_by']) : null;

        $s = CustomerRepository::stats($id) ?: [];
        $flags = customer_flags($s);
        [$lic, $licDays] = license_state($cust['license_expiry']);

        $outNow = BookingRepository::ongoingForCustomer($id);
        $next = BookingRepository::nextForCustomer($id, now());
        $unpaid = BookingRepository::unpaidForCustomer($id);
        $favourite = BookingRepository::favouriteCar($id);
        $notesFromStaff = BookingRepository::ratedForCustomer($id);
        $staffTags = booking_tags_for(array_column($notesFromStaff, 'id'));
        $tagCounts = customer_tag_counts($id);

        $money = null;
        if ($admin) {
            $money = [
                'paid'   => (float) PaymentRepository::totalForCustomer($id),
                'promos' => PromotionRepository::usedByCustomer($id),
            ];
            $rented = (int) ($s['completed'] ?? 0) + (int) ($s['out_now'] ?? 0);
            $money['avg'] = $rented ? (float) $s['total_value'] / $rented : 0;
        }

        // Bookings: the latest 5, or all on request.
        $bookingCount = (int) BookingRepository::countForCustomer($id);
        $showAll  = get('all') === '1';
        $bookings = BookingRepository::recentForCustomer($showAll, $id);

        $dash = '<span class="text-body-secondary">—</span>';

        // One-line verdict for the header.
        $rentals  = (int) ($s['completed'] ?? 0) + (int) ($s['out_now'] ?? 0);
        $avg      = ($s['avg_rating'] ?? null) !== null ? (float) $s['avg_rating'] : null;
        $badCount = array_sum(array_intersect_key($tagCounts, array_filter(booking_tag_defs(), fn($d) => $d[3] === 'bad')));
        if ($flags) {
            $verdict = ['risk', 'bi-flag-fill', 'Take extra care', ucfirst(implode(', ', $flags))];
        } elseif ($rentals === 0) {
            $verdict = ['new', 'bi-person-plus', 'New customer', 'No rentals yet'];
        } elseif ($avg !== null && $avg >= 4.5 && $rentals >= 3) {
            $verdict = ['great', 'bi-patch-check-fill', 'Great customer', $rentals . ' rentals, rated ' . rtrim(rtrim(number_format($avg, 1), '0'), '.') . '★'];
        } else {
            $verdict = ['good', 'bi-check-circle', 'Good standing', $rentals . ' rental' . ($rentals === 1 ? '' : 's') . ($badCount ? ', ' . $badCount . ' problem' . ($badCount === 1 ? '' : 's') . ' marked' : ', no problems marked')];
        }
        $initials = mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($cust['full_name'])), 0, 2))));

        // "Needs attention" rows: [tone, icon, text html, link or null]
        $attention = [];
        foreach ($outNow as $cb) {
            $late = $cb['return_at'] < now();
            $attention[] = [$late ? 'bad' : 'warn', 'bi-car-front',
                '<strong>' . ($late ? 'Overdue' : 'Has a car now') . ':</strong> ' . e($cb['nickname']) . ' (' . e($cb['plate_no']) . '), '
                . ($late ? 'was due ' : 'due back ') . e(format_dt_short($cb['return_at'])), 'bookings/view.php?id=' . $cb['id']];
        }
        if ($unpaid) {
            $owed = array_sum(array_column($unpaid, 'balance'));
            $attention[] = ['bad', 'bi-cash-coin', '<strong>Owes ' . money($owed) . '</strong> for ' . count($unpaid) . ' unpaid booking' . (count($unpaid) === 1 ? '' : 's')
                . ' (' . implode(', ', array_map(fn($u) => '#' . (int) $u['id'], array_slice($unpaid, 0, 4))) . (count($unpaid) > 4 ? ', …' : '') . ')',
                'bookings/view.php?id=' . $unpaid[0]['id']];
        }
        $chargesOwed = ChargeRepository::dueForCustomer($id);
        if ((int) $chargesOwed['n']) {
            $attention[] = ['bad', 'bi-receipt', '<strong>Extra charges due: ' . money($chargesOwed['t']) . '</strong> (' . (int) $chargesOwed['n'] . ' charge' . ((int) $chargesOwed['n'] === 1 ? '' : 's') . ', e.g. late return, fuel, saman)',
                'bookings/view.php?id=' . (int) $chargesOwed['first_id'] . '#charges'];
        }
        if ($lic === 'expired') {
            $attention[] = ['warn', 'bi-person-vcard', '<strong>Licence expired</strong> on ' . e(format_date($cust['license_expiry'])) . '. Ask for the renewed licence.', 'customers/edit.php?id=' . $id];
        } elseif ($lic === 'soon') {
            $attention[] = ['warn', 'bi-person-vcard', '<strong>Licence expires ' . ($licDays === 0 ? 'today' : 'in ' . $licDays . ' day' . ($licDays === 1 ? '' : 's')) . '</strong> (' . e(format_date($cust['license_expiry'])) . ')', 'customers/edit.php?id=' . $id];
        }
        if ($next && date('Y-m-d', strtotime($next['pickup_at'])) === today()) {
            $attention[] = ['info', 'bi-calendar-check', '<strong>Pickup today</strong> at ' . e(date('g:i A', strtotime($next['pickup_at']))) . ', ' . e($next['nickname']), 'bookings/view.php?id=' . $next['id']];
        }

        // Track record: what went well vs problems, with counts.
        $defs = booking_tag_defs();
        $good = $bad = [];
        foreach ($tagCounts as $t => $n) {
            $row = [$defs[$t][1], $defs[$t][0], $n];
            if ($defs[$t][3] === 'good') { $good[] = $row; } else { $bad[] = $row; }
        }
        if ((int) ($s['no_shows'] ?? 0)) { $bad[] = ['bi-person-x', 'No-show', (int) $s['no_shows']]; }
        if ((int) ($s['over_km'] ?? 0)) { $bad[] = ['bi-speedometer2', 'Over km allowance', (int) $s['over_km']]; }
        if ((int) ($s['cancelled'] ?? 0)) { $bad[] = ['bi-x-circle', 'Cancelled', (int) $s['cancelled']]; }
        usort($bad, fn($a, $b) => $b[2] <=> $a[2]);
        usort($good, fn($a, $b) => $b[2] <=> $a[2]);

        $feedbackShown = 3;
        $title = $cust['full_name'];
        view('customers/view', get_defined_vars());
    }
}
