<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-1">
    <a href="<?= e(url('cars/view.php?id=' . $carId)) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to car"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title"><?= e($pageTitle) ?></h1>
</div>
<p class="text-body-secondary mb-3"><?= e($car['nickname']) ?> <span class="plate ms-1"><?= e($car['plate_no']) ?></span>, now at <?= number_format((int) $car['current_mileage']) ?> km</p>

<?= error_box($errors) ?>

<form method="post" enctype="multipart/form-data" id="mtForm" novalidate>
    <?= csrf_field() ?>
    <div class="card mb-3"><div class="card-body">
        <div class="row g-3">
            <?php if ($type === 'custom'): ?>
                <div class="col-12">
                    <label class="form-label" for="title">What was done</label>
                    <input class="form-control" id="title" name="title" value="<?= e($rec['title']) ?>" list="mtSuggestions" maxlength="100" placeholder="e.g. Brake pads" required>
                    <datalist id="mtSuggestions">
                        <?php foreach (maintenance_suggestions() as $sug): ?><option value="<?= e($sug) ?>"><?php endforeach; ?>
                    </datalist>
                    <div class="form-text">Use the same name each time so reminders follow the latest record.</div>
                </div>
            <?php endif; ?>
            <?php if ($type === 'tyre'): ?>
                <div class="col-12">
                    <label class="form-label d-block">Which tyres</label>
                    <div class="btn-group w-100" role="group">
                        <?php foreach (tyre_positions() as $key => $label): ?>
                            <input type="radio" class="btn-check" name="tyre_position" id="pos_<?= $key ?>" value="<?= $key ?>" <?= $rec['tyre_position'] === $key ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="pos_<?= $key ?>"><?= e(['both' => 'All 4', 'front' => 'Front pair', 'rear' => 'Rear pair'][$key]) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            <div class="col-6">
                <label class="form-label" for="service_date">Date</label>
                <input class="form-control" type="date" id="service_date" name="service_date" value="<?= e($rec['service_date']) ?>" max="<?= e(today()) ?>" required>
            </div>
            <div class="col-6">
                <label class="form-label" for="mileage">Mileage at service (km)</label>
                <input class="form-control" id="mileage" name="mileage" value="<?= e($rec['mileage']) ?>" inputmode="numeric" required>
            </div>
            <div class="<?= $labels['months'] ? 'col-6' : 'col-12' ?>">
                <label class="form-label" for="interval_km"><?= e($labels['interval']) ?><?= $type === 'custom' ? ' <span class="optional">(optional)</span>' : '' ?></label>
                <input class="form-control" id="interval_km" name="interval_km" value="<?= e($rec['interval_km']) ?>" inputmode="numeric" placeholder="<?= $type === 'oil' ? 'e.g. 5000' : ($type === 'tyre' ? 'e.g. 40000' : 'e.g. 20000') ?>" <?= $type !== 'custom' ? 'required' : '' ?>>
            </div>
            <?php if ($labels['months']): ?>
                <div class="col-6">
                    <label class="form-label" for="interval_months"><?= e(ucfirst($labels['months'])) ?> <span class="optional">(optional)</span></label>
                    <input class="form-control" id="interval_months" name="interval_months" value="<?= e($rec['interval_months']) ?>" inputmode="numeric">
                </div>
            <?php endif; ?>
            <div class="col-12">
                <div class="alert alert-success py-2 mb-0" id="nextPreview" aria-live="polite" hidden></div>
                <?php if ($type === 'custom'): ?>
                    <div class="form-text">Leave both empty for one-off work. Fill one or both to get a reminder.</div>
                <?php endif; ?>
            </div>
        </div>
    </div></div>

    <div class="card mb-3"><div class="card-body">
        <div class="row g-3">
            <div class="col-6">
                <label class="form-label" for="cost">Cost (RM)</label>
                <input class="form-control" id="cost" name="cost" value="<?= e($rec['cost']) ?>" inputmode="decimal" placeholder="0.00">
            </div>
            <div class="col-6">
                <label class="form-label" for="workshop">Workshop <span class="optional">(optional)</span></label>
                <input class="form-control" id="workshop" name="workshop" value="<?= e($rec['workshop']) ?>" maxlength="150">
            </div>
            <div class="col-12">
                <label class="form-label" for="parts">Spare parts used <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="parts" name="parts" rows="2" placeholder="<?= $type === 'oil' ? 'e.g. 4L fully synthetic 5W-30, oil filter' : ($type === 'tyre' ? 'e.g. 2x Michelin 185/60 R15' : 'e.g. front brake pads, brake cleaner') ?>"><?= e($rec['parts']) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="notes">Notes <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="notes" name="notes" rows="2"><?= e($rec['notes']) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="receipt">Receipt <span class="optional">(optional)</span></label>
                <input class="form-control" type="file" id="receipt" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
                <div class="form-text">Photo or PDF, max 5 MB.</div>
                <?php if ($isEdit && $rec['receipt_file']): ?>
                    <div class="d-flex align-items-center gap-3 mt-2">
                        <a href="<?= e(upload_url($rec['receipt_file'])) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip" aria-hidden="true"></i> View current receipt</a>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="remove_receipt" name="remove_receipt">
                            <label class="form-check-label" for="remove_receipt">Remove</label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div></div>

    <button class="btn btn-primary btn-lg w-100 mb-3"><?= $isEdit ? 'Save changes' : 'Save record' ?></button>
</form>

<?php if ($isEdit && $admin): ?>
    <div class="d-grid mb-4">
        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#confirmDelete" aria-expanded="false" aria-controls="confirmDelete">Delete this record</button>
        <div class="collapse mt-2" id="confirmDelete">
            <div class="card"><div class="card-body">
                <p class="small mb-3">This removes the record and its receipt. If it was the latest of its kind, the reminder goes back to the previous record.</p>
                <form method="post" action="<?= e(url('cars/maintenance-delete.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button class="btn btn-danger w-100">Delete record</button>
                </form>
            </div></div>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const label = <?= json_encode($labels['next']) ?>;
    const current = <?= (int) $car['current_mileage'] ?>;
    const fmt = (n) => n.toLocaleString('en-MY');
    function addMonths(dateStr, m) {
        const [y, mo, d] = dateStr.split('-').map(Number);
        const last = new Date(y, mo - 1 + m + 1, 0).getDate();
        const t = new Date(y, mo - 1 + m, Math.min(d, last));
        return t.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }
    function preview() {
        const km = parseInt(($('mileage').value || '').replace(/,/g, ''), 10);
        const every = parseInt(($('interval_km').value || '').replace(/,/g, ''), 10);
        const months = $('interval_months') ? parseInt($('interval_months').value, 10) : NaN;
        const date = $('service_date').value;
        const parts = [];
        if (!isNaN(km) && !isNaN(every) && every > 0) {
            const next = km + every;
            const left = next - current;
            parts.push('at <strong>' + fmt(next) + ' km</strong> (' + (left > 0 ? fmt(left) + ' km from now' : 'already passed') + ')');
        }
        if (date && !isNaN(months) && months > 0) {
            parts.push('by <strong>' + addMonths(date, months) + '</strong>');
        }
        const box = $('nextPreview');
        box.hidden = parts.length === 0;
        box.innerHTML = '<i class="bi bi-calendar-check" aria-hidden="true"></i> ' + label + ' ' + parts.join(' or ');
    }
    ['mileage', 'interval_km', 'interval_months', 'service_date'].forEach(id => {
        if ($(id)) $(id).addEventListener('input', preview);
    });
    preview();
})();
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
