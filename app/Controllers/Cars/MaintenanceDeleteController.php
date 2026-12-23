<?php

namespace App\Controllers\Cars;

use App\Repositories\MaintenanceRepository;

/**
 * Delete a maintenance record (admin only, POST only).
 */
final class MaintenanceDeleteController
{
    public function __invoke(): void
    {
        require_admin();

        if (!is_post()) {
            redirect('cars/index.php');
        }

        $id  = (int) post('id');
        $rec = MaintenanceRepository::findWithCar($id);
        if (!$rec) {
            flash('danger', 'That maintenance record no longer exists.');
            redirect('cars/index.php');
        }

        MaintenanceRepository::delete($id);
        delete_upload($rec['receipt_file']);
        log_activity('maintenance.delete', 'Deleted ' . strtolower(maintenance_record_label($rec)) . ' of ' . format_date($rec['service_date'])
            . ' for ' . $rec['nickname'] . ' (' . money($rec['cost']) . ')', 'car', (int) $rec['car_id']);
        flash('success', 'Maintenance record deleted.');
        redirect('cars/view.php?id=' . (int) $rec['car_id']);
    }
}
