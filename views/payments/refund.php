<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url($back)) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title">Give money back</h1>
</div>
<p class="text-body-secondary">#<?= $bookingId ?>, <?= e($b['full_name']) ?>, <?= e($b['nickname']) ?></p>

<div class="card"><div class="card-body">
    <?= error_box($errors) ?>
    <form method="post">
        <?= csrf_field() ?>
        <fieldset class="mb-3">
            <legend class="form-label fs-6">What for</legend>
            <?php foreach ($max as $k => $most): ?>
                <div class="form-check mb-1">
                    <input class="form-check-input" type="radio" name="what" id="w_<?= e($k) ?>" value="<?= e($k) ?>" data-max="<?= e(number_format($most, 2, '.', '')) ?>" <?= $form['what'] === $k ? 'checked' : '' ?> required>
                    <label class="form-check-label" for="w_<?= e($k) ?>"><?= e($labels[$k]) ?> <span class="text-body-secondary">(up to <?= money($most) ?>)</span></label>
                </div>
            <?php endforeach; ?>
        </fieldset>
        <div class="mb-3">
            <label class="form-label" for="amount">Amount (RM)</label>
            <input class="form-control" id="amount" name="amount" inputmode="decimal" value="<?= e($form['amount']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="method">Given back by</label>
            <select class="form-select" id="method" name="method"><?php foreach (payment_methods() as $k => $l): ?><option value="<?= e($k) ?>" <?= $form['method'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="note">Reason <span class="optional">(needed for a refund, optional for the deposit)</span></label>
            <input class="form-control" id="note" name="note" maxlength="255" value="<?= e($form['note']) ?>">
        </div>
        <button class="btn btn-primary btn-lg w-100">Record money given back</button>
        <p class="form-text mb-0">This only records it. Hand over the cash or make the transfer yourself.</p>
    </form>
</div></div>
<script>
document.querySelectorAll('input[name="what"]').forEach(r => r.addEventListener('change', () => { document.getElementById('amount').value = r.dataset.max; }));
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
