<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url($isEdit ? 'bookings/view.php?id=' . $id : 'bookings/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title"><?= e($title) ?></h1>
</div>

<?= error_box($errors) ?>
<?php if ($isEdit && $booking['status'] !== 'confirmed'): ?>
    <div class="alert alert-warning"><?= e(['ongoing' => 'The car is out.', 'completed' => 'This booking is finished.', 'cancelled' => 'This booking is cancelled. Changing it does not bring it back.', 'no_show' => 'This booking is a no-show. Changing it does not bring it back.'][$booking['status']]) ?><?= in_array($booking['status'], ['ongoing', 'completed'], true) ? ' Your changes correct the record.' : '' ?></div>
<?php endif; ?>

<form method="post" id="bookingForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="customer_id" id="customer_id" value="<?= e($form['customer_id']) ?>">

    <div class="cols cols-form"><div class="c-main">
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="section-title">Customer</h2>
            <div id="customerSelected" class="<?= $selectedCustomer ? '' : 'd-none' ?>">
                <div class="d-flex justify-content-between align-items-center gap-2 border rounded p-2 ps-3">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate" id="customerName"><?= e($selectedCustomer['full_name'] ?? '') ?></div>
                        <small class="text-body-secondary" id="customerDetail"><?= $selectedCustomer ? e(strtoupper($selectedCustomer['id_type']) . ' ' . $selectedCustomer['id_number'] . ', ' . $selectedCustomer['phone']) : '' ?></small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="customerChange">Change</button>
                </div>
            </div>
            <div id="customerPicker" class="<?= $selectedCustomer ? 'd-none' : '' ?>">
                <label class="visually-hidden" for="customerSearch">Find customer</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input class="form-control border-start-0" type="search" id="customerSearch" placeholder="Name, IC/passport or phone" autocomplete="off">
                </div>
                <div class="list-group search-results mt-2" id="customerResults" aria-live="polite"></div>
                <a href="<?= e(url('customers/edit.php?next=' . rawurlencode($nextUrl))) ?>" class="btn btn-outline-secondary w-100 mt-2" id="newCustomerLink">
                    <i class="bi bi-person-plus" aria-hidden="true"></i>New customer
                </a>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="section-title">Time and car</h2>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="pickup">Pickup</label>
                    <input class="form-control" type="datetime-local" id="pickup" name="pickup" value="<?= e($form['pickup']) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="hours">Duration in hours</label>
                    <input class="form-control" id="hours" name="hours" value="<?= e($form['hours']) ?>" inputmode="numeric" required>
                    <?= hour_chips('hours') ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="car_id">Car</label>
                    <select class="form-select" id="car_id" name="car_id" required>
                        <option value="">Choose a car</option>
                        <?php foreach ($cars as $c): ?>
                            <option value="<?= $c['id'] ?>" data-label="<?= e($c['nickname'] . ' (' . $c['plate_no'] . ', ' . $c['model'] . ')') ?>" <?= (string) $c['id'] === $form['car_id'] ? 'selected' : '' ?>>
                                <?= e($c['nickname'] . ' (' . $c['plate_no'] . ', ' . $c['model'] . ')') ?><?= $c['status'] !== 'active' ? ' – ' . $c['status'] : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" id="carHint">Cars already booked for this time are marked.</div>
                </div>
                <?php if (isset($form['pickup_place'])): ?>
                <div class="col-sm-6"><?= place_field('pickup_place', 'Pickup place', $form['pickup_place'], 'Where the car is') ?></div>
                <div class="col-sm-6"><?= place_field('return_place', 'Drop-off place', $form['return_place'], 'Same as pickup') ?></div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="form-label" for="promo_code">Promo code <span class="optional">(optional)</span></label>
                    <input class="form-control text-uppercase" id="promo_code" name="promo_code" value="<?= e($form['promo_code']) ?>" autocapitalize="characters" autocomplete="off">
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($form['mileage_pickup'])): ?>
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="section-title">Mileage<?= isset($form['mileage_return']) ? ' and return' : '' ?></h2>
            <div class="row g-3">
                <div class="col-6"><label class="form-label" for="mileage_pickup">At pickup (km)</label>
                    <input class="form-control" id="mileage_pickup" name="mileage_pickup" value="<?= e($form['mileage_pickup']) ?>" inputmode="numeric" required></div>
                <?php if (isset($form['mileage_return'])): ?>
                <div class="col-6"><label class="form-label" for="mileage_return">At return (km)</label>
                    <input class="form-control" id="mileage_return" name="mileage_return" value="<?= e($form['mileage_return']) ?>" inputmode="numeric" required></div>
                <div class="col-12"><label class="form-label" for="returned_at">Car came back at</label>
                    <input class="form-control" type="datetime-local" id="returned_at" name="returned_at" value="<?= e($form['returned_at']) ?>"></div>
                <?php endif; ?>
            </div>
            <div class="form-text">If you change the car, enter the mileage of the new one.</div>
        </div>
    </div>
    <?php endif; ?>

    </div><div class="c-side">
    <div class="card mb-3">
        <div class="card-body">
            <h2 class="section-title">Summary</h2>
            <div id="quote" class="text-body-secondary" aria-live="polite">Choose a customer, time and car to see the price.</div>
            <?php if ($isEdit): ?>
            <fieldset id="carPriceBox" class="border-top pt-3 mt-3" hidden>
                <legend class="fs-6 fw-semibold mb-1">This car has other prices</legend>
                <?php foreach (['old' => 'Keep the price', 'new' => 'Use the new car\'s price'] as $k => $l): ?>
                <div class="form-check mb-2"><input class="form-check-input" type="radio" name="car_price" id="cp_<?= $k ?>" value="<?= $k ?>" <?= post('car_price') === $k ? 'checked' : '' ?>>
                    <label class="form-check-label" for="cp_<?= $k ?>"><?= e($l) ?>: <strong data-price="<?= $k ?>"></strong></label></div>
                <?php endforeach; ?>
                <div class="form-text">Late, extra km and extra time fees follow the same choice.</div>
            </fieldset>
            <?php endif; ?>
            <?php if ($isEdit && $booking['payment_status'] === 'paid'): $sel = post('settle'); ?>
            <fieldset id="settleBox" class="border-top pt-3 mt-3" hidden>
                <legend class="fs-6 fw-semibold mb-1">Already paid: <span id="settleText"></span></legend>
                <div class="form-check mb-2" id="settleCharge"><input class="form-check-input" type="radio" name="settle" id="s_charge" value="charge" <?= $sel === 'charge' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="s_charge">Collect the <span data-diff></span> difference <small class="d-block text-body-secondary">Added as an extra charge to pay</small></label></div>
                <div class="form-check mb-2"><input class="form-check-input" type="radio" name="settle" id="s_correct" value="correct" <?= $sel === 'correct' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="s_correct">Correct the payment to <span data-new></span> <small class="d-block text-body-secondary">The recorded amount is wrong, or the difference is already settled</small></label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="settle" id="s_keep" value="keep" <?= $sel === 'keep' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="s_keep">Keep what was paid <small class="d-block text-body-secondary">No money changes</small></label></div>
            </fieldset>
            <?php endif; ?>
        </div>
    </div>

    <div class="action-bar mb-3">
        <div>
            <div class="total-lbl">Total</div>
            <div class="total" id="barTotal">–</div>
        </div>
        <button class="btn btn-primary btn-lg" id="submitBtn"><?= $isEdit ? 'Save changes' : 'Create booking' ?></button>
    </div>
    </div></div>
</form>

<script>
(function () {
    const quoteUrl    = <?= json_encode(url('api/quote.php')) ?>;
    const customerUrl = <?= json_encode(url('api/customers.php')) ?>;
    const newCustBase = <?= json_encode(url('customers/edit.php')) ?>;
    const bookingId   = <?= json_encode($id) ?>;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let lastErrors = [];

    // ---- Customer search ----
    let searchTimer;
    $('customerSearch').addEventListener('input', function () {
        clearTimeout(searchTimer);
        const term = this.value.trim();
        searchTimer = setTimeout(async () => {
            if (term.length < 2) { $('customerResults').innerHTML = ''; return; }
            try {
                const res  = await fetch(customerUrl + '?q=' + encodeURIComponent(term));
                const data = await res.json();
                $('customerResults').innerHTML = data.results.length
                    ? data.results.map(r => `<button type="button" class="list-group-item list-group-item-action py-2" data-id="${r.id}" data-name="${esc(r.name)}" data-detail="${esc(r.detail)}">
                            <div class="fw-semibold">${esc(r.name)} ${r.expired ? '<span class="status st-no_show ms-1">Licence expired</span>' : ''}</div>
                            <small class="text-body-secondary">${esc(r.detail)}</small></button>`).join('')
                    : '<div class="list-group-item text-body-secondary">No match. Add them as a new customer below.</div>';
            } catch (e) {
                $('customerResults').innerHTML = '<div class="list-group-item text-danger">Search failed. Check your connection.</div>';
            }
        }, 250);
    });
    $('customerResults').addEventListener('click', function (ev) {
        const btn = ev.target.closest('[data-id]');
        if (!btn) return;
        $('customer_id').value = btn.dataset.id;
        $('customerName').textContent = btn.dataset.name;
        $('customerDetail').textContent = btn.dataset.detail;
        $('customerSelected').classList.remove('d-none');
        $('customerPicker').classList.add('d-none');
        $('customerResults').innerHTML = '';
        refreshQuote();
    });
    $('customerChange').addEventListener('click', function () {
        $('customer_id').value = '';
        $('customerSelected').classList.add('d-none');
        $('customerPicker').classList.remove('d-none');
        $('customerSearch').value = '';
        $('customerSearch').focus();
        refreshQuote();
    });

    // Keep the "New customer" link pointing back here with the current car/time.
    function updateNewCustomerLink() {
        const p = new URLSearchParams();
        if ($('car_id').value) p.set('car_id', $('car_id').value);
        if ($('pickup').value) p.set('pickup', $('pickup').value);
        if ($('hours').value) p.set('hours', $('hours').value);
        $('newCustomerLink').href = newCustBase + '?next=' + encodeURIComponent('staff/bookings/new?' + p.toString());
    }

    // Mark cars that are already booked for the chosen time.
    function markBusyCars(busyIds, closeIds) {
        const busy = new Set(busyIds.map(String)), close = new Set((closeIds || []).map(String));
        let free = 0;
        Array.from($('car_id').options).forEach(o => {
            if (!o.value) return;
            const isBusy = busy.has(o.value);
            o.textContent = o.dataset.label + (isBusy ? ' – booked' : (close.has(o.value) ? ' – inside the gap' : ''));
            if (!isBusy) free++;
        });
        $('carHint').textContent = ($('pickup').value && $('hours').value)
            ? free + ' of ' + ($('car_id').options.length - 1) + ' cars free for this time.'
            : 'Cars already booked for this time are marked.';
    }

    // ---- Live quote ----
    let quoteTimer, quoteSeq = 0;
    function refreshQuote() {
        updateNewCustomerLink();
        clearTimeout(quoteTimer);
        quoteTimer = setTimeout(async () => {
            const seq = ++quoteSeq;
            const p = new URLSearchParams({
                customer_id: $('customer_id').value, car_id: $('car_id').value, pickup: $('pickup').value,
                hours: $('hours').value, promo_code: $('promo_code').value, booking_id: bookingId
            });
            document.querySelectorAll('[name^=pickup_place], [name^=return_place], [name=car_price]:checked').forEach(i => p.set(i.name, i.value));
            let q;
            try {
                const res = await fetch(quoteUrl + '?' + p.toString());
                q = await res.json();
            } catch (e) {
                return; // the server still checks everything on save
            }
            if (seq !== quoteSeq) return; // a newer request is on its way
            markBusyCars(q.busy_car_ids || [], q.close_car_ids);
            lastErrors = q.errors;
            const here = document.querySelector('#pickup_place option[value=""]');
            if (here) here.textContent = 'Where the car is' + (q.car_place ? ': ' + q.car_place : '');
            const choice = $('carPriceBox');
            if (choice) {
                choice.hidden = !q.price_choice;
                choice.querySelectorAll('input').forEach(i => { i.disabled = !q.price_choice; i.required = !!q.price_choice; });
                if (q.price_choice) choice.querySelectorAll('[data-price]').forEach(s => { s.textContent = q.price_choice[s.dataset.price]; });
            }

            let html = '';
            if (q.return_at) {
                html += `<div class="quote-row"><span>Return</span><span class="text-body fw-semibold text-end">${esc(q.return_at)}</span></div>`;
            }
            if (q.base_price) {
                const covered = q.covered_hours && +q.covered_hours > +$('hours').value ? `, charged as ${q.covered_hours}h` : '';
                html += `<div class="quote-row"><span>Price (${esc(q.breakdown)}${covered})</span><span class="text-body">${esc(q.base_price)}</span></div>`;
                if (q.surcharge) html += `<div class="quote-row"><span>Surcharge (${esc(q.surcharge_label)})</span><span class="text-body">+ ${esc(q.surcharge)}</span></div>`;
                if (q.km_allowance) html += `<div class="quote-row"><span>Distance allowance</span><span class="text-body">${esc(q.km_allowance)}</span></div>`;
                if (q.promo) html += `<div class="quote-row"><span>Promo ${esc(q.promo)}</span><span class="text-success">− ${esc(q.discount)}</span></div>`;
                html += `<div class="quote-row quote-total text-body"><span>Total</span><span>${esc(q.final_price)}</span></div>`;
            }
            if (q.conflicts.length) {
                html += '<div class="text-danger small mt-2">Already booked:<br>' + q.conflicts.map(esc).join('<br>') + '</div>';
            }
            q.warnings.forEach(w => html += `<div class="alert alert-warning py-2 px-3 mt-2 mb-0 small"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> ${esc(w)}</div>`);
            q.errors.forEach(e => html += `<div class="text-danger small mt-1"><i class="bi bi-x-circle" aria-hidden="true"></i> ${esc(e)}</div>`);
            $('quote').innerHTML = html || 'Choose a customer, time and car to see the price.';
            $('barTotal').textContent = q.final_price || '–';
            const box = $('settleBox');
            if (box) {
                box.hidden = !q.change;
                box.querySelectorAll('input').forEach(i => { i.disabled = !q.change; i.required = !!q.change; });
                if (q.change) {
                    $('settleText').textContent = q.change.old + ', new price ' + q.change.new;
                    box.querySelector('[data-diff]').textContent = q.change.diff;
                    box.querySelector('[data-new]').textContent = q.change.new;
                    $('settleCharge').hidden = !q.change.up;
                    $('s_charge').disabled = !q.change.up;
                    if (!q.change.up) $('s_charge').checked = false;
                }
            }
        }, 250);
    }
    ['car_id', 'pickup', 'hours', 'promo_code'].forEach(id => {
        $(id).addEventListener('input', refreshQuote);
        $(id).addEventListener('change', refreshQuote);
    });
    document.querySelectorAll('[name^=pickup_place], [name^=return_place], [name=car_price]').forEach(i => i.addEventListener('change', refreshQuote));

    // Don't send a form that the preview already knows is incomplete; point to the first problem instead.
    $('bookingForm').addEventListener('submit', function (ev) {
        const box = [$('carPriceBox'), $('settleBox')].find(b => b && !b.hidden && !b.querySelector('input:checked'));
        if (box) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            box.querySelector('input:not(:disabled)').focus();
            return;
        }
        if (lastErrors.length) {
            ev.preventDefault();
            $('quote').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, true);

    refreshQuote();
})();
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
