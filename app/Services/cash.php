<?php
/* ---------------------------------------------------------------
 * Cash close
 * ------------------------------------------------------------- */

/** Cash that should be in the drawer for a day: rental payments, deposits and extra charges in cash, less cash given back. */
function cash_expected(string $date): float
{
    $from = $date . ' 00:00:00';
    $to   = date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00';
    return (float) q("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE method = 'cash' AND paid_at >= ? AND paid_at < ?", [$from, $to])->fetchColumn()
         + (float) q("SELECT COALESCE(SUM(amount), 0) FROM booking_charges WHERE waived = 0 AND paid_method = 'cash' AND paid_at >= ? AND paid_at < ?", [$from, $to])->fetchColumn();
}
