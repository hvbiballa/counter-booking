<?php

namespace App\Controllers\Cars;

use App\Repositories\CarRepository;
use UploadError;

/**
 * Create / edit a car (admin only). Cars are retired, not deleted.
 */
final class EditController
{
    public function __invoke(): void
    {
        require_admin();

        $id     = (int) get('id');
        $isEdit = $id > 0;

        $car = ['nickname' => '', 'plate_no' => '', 'model' => '', 'year' => '', 'photo' => null,
                'starting_mileage' => '', 'current_mileage' => '', 'status' => 'active', 'road_tax_expiry' => '', 'insurance_expiry' => '',
                'price_group_id' => PRICE_GROUP_STANDARD, 'place' => ''];
        $groups = price_groups();
        if ($isEdit) {
            $car = CarRepository::find($id);
            if (!$car) {
                abort(404, 'Car not found.');
            }
        }

        $errors = [];

        if (is_post()) {
            $car['nickname'] = post('nickname');
            $car['plate_no'] = strtoupper(preg_replace('/\s+/', ' ', post('plate_no')));
            $car['model']    = post('model');
            $car['year']     = post('year');
            $status          = post('status');
            $car['status']   = isset(car_statuses()[$status]) ? $status : 'active';
            $wasPlace        = $car['place'];
            if (isset($groups[(int) post('price_group_id')])) {
                $car['price_group_id'] = (int) post('price_group_id');
            }
            if (locations_on()) {
                $car['place'] = post_place('place');
            }
            $starting        = to_uint(post('starting_mileage'));
            $current         = to_uint(post('current_mileage'));
            $car['road_tax_expiry']  = post('road_tax_expiry');
            $car['insurance_expiry'] = post('insurance_expiry');
            $roadTax   = $car['road_tax_expiry'] === '' ? null : parse_date($car['road_tax_expiry']);
            $insurance = $car['insurance_expiry'] === '' ? null : parse_date($car['insurance_expiry']);
            if ($car['road_tax_expiry'] !== '' && !$roadTax) {
                $errors[] = 'Enter a valid road tax expiry date, or leave it empty.';
            }
            if ($car['insurance_expiry'] !== '' && !$insurance) {
                $errors[] = 'Enter a valid insurance expiry date, or leave it empty.';
            }

            if ($car['nickname'] === '') {
                $errors[] = 'Nickname is required.';
            }
            if ($car['plate_no'] === '') {
                $errors[] = 'Number plate is required.';
            } elseif (CarRepository::plateTaken($car['plate_no'], $id)) {
                $errors[] = 'Another car already has this number plate.';
            }
            if ($car['model'] === '') {
                $errors[] = 'Model is required.';
            }
            $year = to_uint($car['year']);
            if ($year === null || $year < 1980 || $year > (int) date('Y') + 1) {
                $errors[] = 'Enter a valid year.';
            }
            if ($starting === null) {
                $errors[] = 'Starting mileage must be a whole number.';
            }
            if ($isEdit && $current === null) {
                $errors[] = 'Current mileage must be a whole number.';
            }
            if (!$isEdit) {
                $current = $starting; // new car: current = starting
            }
            if ($starting !== null && $current !== null && $current < $starting) {
                $errors[] = 'Current mileage cannot be lower than starting mileage.';
            }

            $newPhoto = null;
            if (!$errors) {
                try {
                    $newPhoto = save_upload('photo', 'cars', UPLOAD_TYPES_IMAGE);
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
            }

            if (!$errors) {
                $photo = $newPhoto ?? $car['photo'];
                if ($isEdit && isset($_POST['remove_photo']) && !$newPhoto) {
                    $photo = null;
                }
                $params = [$car['nickname'], $car['plate_no'], $car['model'], $year, $photo, $starting, $current, $car['status'], $roadTax, $insurance, $car['price_group_id'], $car['place']];

                if ($isEdit) {
                    CarRepository::update(array_merge($params, [$id]));
                    if ($photo !== $car['photo']) {
                        delete_upload($car['photo']);
                    }
                    log_activity('car.edit', 'Edited car ' . $car['nickname'] . ' (' . $car['plate_no'] . '), status ' . $car['status'] . ', prices ' . $groups[$car['price_group_id']]['name'] . ($car['place'] !== $wasPlace ? ', moved to ' . ($car['place'] ?: place_default()) : ''), 'car', $id);
                    flash('success', 'Car updated.');
                    redirect('cars/view.php?id=' . $id);
                }
                CarRepository::insert($params);
                $newId = (int) db()->lastInsertId();
                log_activity('car.create', 'Added car ' . $car['nickname'] . ' (' . $car['plate_no'] . ')', 'car', $newId);
                flash('success', 'Car added. Record its last oil and tyre change so reminders can start.');
                redirect('cars/view.php?id=' . $newId);
            }
            $car['starting_mileage'] = post('starting_mileage');
            $car['current_mileage']  = post('current_mileage');
        }

        $title = $isEdit ? 'Edit car' : 'Add car';
        view('cars/edit', get_defined_vars());
    }
}
