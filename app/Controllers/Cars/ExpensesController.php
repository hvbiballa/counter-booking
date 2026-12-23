<?php

namespace App\Controllers\Cars;

use App\Repositories\CarRepository;
use App\Repositories\ExpenseRepository;
use UploadError;

/**
 * Admin: add or delete a car running cost (insurance, road tax, loan, parking, ...).
 */
final class ExpensesController
{
    public function __invoke(): void
    {
        $user = require_admin();

        if (!is_post()) {
            redirect('cars/index.php');
        }
        if (post('action') === 'add') {
            $carId  = (int) post('car_id');
            $car    = CarRepository::findName($carId);
            $cat    = post('category');
            $amount = to_money(str_replace(',', '', post('amount')));
            $date   = parse_date(post('expense_date'));
            if (!$car) {
                abort(404, 'Car not found.');
            }
            if (!isset(expense_categories()[$cat]) || $amount === null || (float) $amount <= 0 || !$date || $date > today()) {
                flash('danger', 'Choose a category, an amount above 0 and a date that is not in the future.');
                redirect('cars/view.php?id=' . $carId . '#expenses');
            }
            try {
                $receipt = save_upload('receipt', 'expenses', UPLOAD_TYPES_PROOF);
            } catch (UploadError $ex) {
                flash('danger', $ex->getMessage());
                redirect('cars/view.php?id=' . $carId . '#expenses');
            }
            $note = trim(post('note'));
            ExpenseRepository::insert($carId, $cat, $amount, $date, $note !== '' ? mb_substr($note, 0, 255) : null, $receipt, $user['id'], now());
            log_activity('expense.create', 'Recorded ' . expense_categories()[$cat] . ' ' . money($amount) . ' for ' . $car['nickname'], 'car', $carId);
            flash('success', 'Cost recorded.');
            redirect('cars/view.php?id=' . $carId . '#expenses');
        }
        if (post('action') === 'delete') {
            $ex = ExpenseRepository::findWithCar((int) post('id'));
            if (!$ex) {
                abort(404, 'Cost not found.');
            }
            ExpenseRepository::delete($ex['id']);
            delete_upload($ex['receipt_file']);
            log_activity('expense.delete', 'Deleted ' . (expense_categories()[$ex['category']] ?? $ex['category']) . ' ' . money($ex['amount']) . ' of ' . format_date($ex['expense_date']) . ' for ' . $ex['nickname'], 'car', (int) $ex['car_id']);
            flash('success', 'Cost deleted.');
            redirect('cars/view.php?id=' . (int) $ex['car_id'] . '#expenses');
        }
        abort(400, 'Unknown action.');
    }
}
