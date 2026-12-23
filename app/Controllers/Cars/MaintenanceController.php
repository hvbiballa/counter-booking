<?php

namespace App\Controllers\Cars;

use App\Repositories\CarRepository;
use App\Repositories\MaintenanceRepository;
use UploadError;

/**
 * Record or edit a maintenance record.
 * Admin: add, edit and delete any record. Staff: add records, and fix their own within MAINT_STAFF_EDIT_HOURS.
 * New:  ?car_id=1&type=oil|tyre|custom  (optional: &position=front|rear|both, &title=Brake%20pads)
 * Edit: ?id=5
 */
final class MaintenanceController
{
    public function __invoke(): void
    {
        $user  = require_login();
        $admin = is_admin();

        $id     = (int) get('id');
        $isEdit = $id > 0;

        if ($isEdit) {
            $rec = MaintenanceRepository::find($id);
            if (!$rec) {
                abort(404, 'Maintenance record not found.');
            }
            $carId = (int) $rec['car_id'];
            $type  = $rec['type'];
            if (!maintenance_can_edit($rec)) {
                flash('danger', $admin ? 'You can\'t edit this record.' : 'Only the admin can change this record. You can fix your own records for ' . MAINT_STAFF_EDIT_HOURS . ' hours after saving them.');
                redirect('cars/view.php?id=' . $carId);
            }
        } else {
            $carId = (int) get('car_id');
            $type  = get('type');
            if (!isset(maintenance_types()[$type])) {
                abort(404, 'Unknown maintenance type.');
            }
        }
        $car = CarRepository::find($carId);
        if (!$car) {
            abort(404, 'Car not found.');
        }

        if (!$isEdit) {
            // Start from sensible defaults; reuse the intervals from the last record of the same kind.
            $position = isset(tyre_positions()[get('position')]) ? get('position') : 'both';
            $title    = mb_substr(get('title'), 0, 100);
            $prevSql  = 'SELECT interval_km, interval_months, workshop FROM car_maintenance WHERE car_id = ? AND type = ?';
            $prevArgs = [$carId, $type];
            if ($type === 'custom' && $title !== '') {
                $prevSql   .= ' AND title = ?';
                $prevArgs[] = $title;
            }
            $prev = MaintenanceRepository::previousService($prevSql, $prevArgs) ?: [];
            $rec = [
                'tyre_position'   => $type === 'tyre' ? $position : null,
                'title'           => $title,
                'service_date'    => today(),
                'mileage'         => (string) $car['current_mileage'],
                'interval_km'     => $prev['interval_km'] ?? '',
                'interval_months' => $prev['interval_months'] ?? ($type === 'oil' ? OIL_DEFAULT_MONTHS : ''),
                'parts'           => '',
                'workshop'        => $prev['workshop'] ?? '',
                'cost'            => '',
                'receipt_file'    => null,
                'notes'           => '',
            ];
        }

        $labels = [
            'oil'    => ['title' => 'Oil change', 'interval' => 'Change every (km)', 'months' => 'or every (months)', 'next' => 'Next oil change'],
            'tyre'   => ['title' => 'Tyre change', 'interval' => 'Replace every (km)', 'months' => null, 'next' => 'Next tyre change'],
            'custom' => ['title' => 'Other work', 'interval' => 'Repeat every (km)', 'months' => 'or every (months)', 'next' => 'Next time'],
        ][$type];

        $errors = [];

        if (is_post()) {
            $rec['service_date']    = post('service_date');
            $rec['mileage']         = post('mileage');
            $rec['interval_km']     = post('interval_km');
            $rec['interval_months'] = $labels['months'] ? post('interval_months') : '';
            $rec['parts']           = post('parts');
            $rec['workshop']        = post('workshop');
            $rec['cost']            = post('cost');
            $rec['notes']           = post('notes');
            if ($type === 'tyre') {
                $rec['tyre_position'] = isset(tyre_positions()[post('tyre_position')]) ? post('tyre_position') : 'both';
            }
            if ($type === 'custom') {
                $rec['title'] = mb_substr(post('title'), 0, 100);
            }

            $date = parse_date($rec['service_date']);
            if (!$date) {
                $errors[] = 'Enter the date of the service.';
            } elseif ($date > today()) {
                $errors[] = 'The service date cannot be in the future.';
            }
            $km = to_uint($rec['mileage']);
            if ($km === null) {
                $errors[] = 'Enter the mileage at the service as a whole number.';
            }
            $intervalKm = $rec['interval_km'] === '' ? null : to_uint(str_replace(',', '', $rec['interval_km']));
            if ($type !== 'custom' && !$intervalKm) {
                $errors[] = $labels['interval'] . ' is required, e.g. 5000.';
            } elseif ($rec['interval_km'] !== '' && (!$intervalKm || $intervalKm < 100 || $intervalKm > 300000)) {
                $errors[] = $labels['interval'] . ' must be a whole number between 100 and 300,000.';
            }
            $months = $rec['interval_months'] === '' ? null : to_uint($rec['interval_months']);
            if ($rec['interval_months'] !== '' && (!$months || $months > 60)) {
                $errors[] = 'Months must be a whole number between 1 and 60, or left empty.';
            }
            if ($type === 'custom' && $rec['title'] === '') {
                $errors[] = 'Enter what work was done, e.g. "Brake pads".';
            }
            $cost = to_money($rec['cost'] === '' ? '0' : str_replace(',', '', $rec['cost']));
            if ($cost === null) {
                $errors[] = 'Enter the cost as a number, e.g. 120 or 120.50.';
            }

            $newReceipt = null;
            if (!$errors) {
                try {
                    $newReceipt = save_upload('receipt', 'maintenance', UPLOAD_TYPES_PROOF);
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
            }

            if (!$errors) {
                $receipt = $newReceipt ?? $rec['receipt_file'];
                if ($isEdit && isset($_POST['remove_receipt']) && !$newReceipt) {
                    $receipt = null;
                }
                $values = [
                    $type === 'custom' ? $rec['title'] : null,
                    $type === 'tyre' ? $rec['tyre_position'] : null,
                    $date, $km, $intervalKm, $months,
                    $rec['parts'] !== '' ? $rec['parts'] : null,
                    $rec['workshop'] !== '' ? $rec['workshop'] : null,
                    $cost, $receipt,
                    $rec['notes'] !== '' ? $rec['notes'] : null,
                ];

                $pdo = db();
                $pdo->beginTransaction();
                if ($isEdit) {
                    $recId = $id;
                    MaintenanceRepository::update(array_merge($values, [$id]));
                } else {
                    MaintenanceRepository::insert(array_merge($values, [$carId, $type, $user['id']]));
                    $recId = (int) $pdo->lastInsertId();
                }
                // The odometer reading at the workshop can be newer than the last handover/return.
                CarRepository::raiseMileage($km, $carId);
                $pdo->commit();

                if ($isEdit && $receipt !== $rec['receipt_file']) {
                    delete_upload($rec['receipt_file']);
                }
                log_activity($isEdit ? 'maintenance.edit' : 'maintenance.create',
                    ($isEdit ? 'Edited ' : 'Recorded ') . strtolower(maintenance_record_label(['type' => $type, 'title' => $rec['title'], 'tyre_position' => $rec['tyre_position']]))
                    . ' for ' . $car['nickname'] . ' at ' . number_format($km) . ' km, ' . money($cost), 'maintenance', $recId);
                flash('success', ($isEdit ? 'Maintenance record updated: ' : 'Recorded: ')
                    . maintenance_record_label(['type' => $type, 'title' => $rec['title'], 'tyre_position' => $rec['tyre_position']]) . '.'
                    . ($admin ? '' : ' You can fix it from the car page for the next ' . MAINT_STAFF_EDIT_HOURS . ' hours.'));
                redirect('cars/view.php?id=' . $carId);
            }
        }

        $pageTitle = ($isEdit ? 'Edit ' . strtolower($labels['title']) : $labels['title']);
        $title = $pageTitle . ' – ' . $car['nickname'];
        view('cars/maintenance', get_defined_vars());
    }
}
