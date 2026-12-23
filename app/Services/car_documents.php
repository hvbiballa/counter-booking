<?php
/* ---------------------------------------------------------------
 * Car documents and expenses
 * ------------------------------------------------------------- */

const CAR_DOC_WARN_DAYS = 30;

/** Short warnings for road tax and insurance: expired, or expiring within CAR_DOC_WARN_DAYS. */
function car_document_alerts(array $car): array
{
    $out = [];
    foreach (['road_tax_expiry' => 'Road tax', 'insurance_expiry' => 'Insurance'] as $col => $label) {
        $d = $car[$col] ?? null;
        if (!$d) {
            continue;
        }
        $days = (int) floor((strtotime($d) - strtotime(today())) / 86400);
        if ($days < 0) {
            $out[] = $label . ' expired on ' . format_date($d);
        } elseif ($days <= CAR_DOC_WARN_DAYS) {
            $out[] = $label . ' expires ' . ($days === 0 ? 'today' : 'in ' . $days . ' day' . ($days === 1 ? '' : 's')) . ' (' . format_date($d) . ')';
        }
    }
    return $out;
}

function expense_categories(): array
{
    return [
        'insurance' => 'Insurance',
        'road_tax'  => 'Road tax',
        'loan'      => 'Loan / instalment',
        'parking'   => 'Parking',
        'fuel'      => 'Fuel',
        'cleaning'  => 'Cleaning',
        'other'     => 'Other',
    ];
}
