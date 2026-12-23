<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('bookings/view.php?id=' . $bookingId)) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title"><?= e($title) ?></h1>
</div>

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="min-w-0">
            <div class="fw-semibold text-truncate">#<?= $bookingId ?>, <?= e($b['full_name']) ?></div>
            <small class="text-body-secondary"><?= e($b['nickname']) ?>, <?= e(format_range($b['pickup_at'], $b['return_at'])) ?></small>
        </div>
        <div class="text-end text-nowrap">
            <div class="fs-4 fw-bold"><?= money($kind === 'rental' ? $balance : $b['final_price']) ?></div>
            <?php if ($kind === 'rental' && (float) $b['paid_amount'] > 0): ?><small class="text-body-secondary">left of <?= money($b['final_price']) ?></small><?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?= error_box($errors) ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="amount">Amount (RM)</label>
                <input class="form-control form-control-lg" id="amount" name="amount" inputmode="decimal" value="<?= e($form['amount']) ?>" required>
                <div class="form-text"><?= $kind === 'deposit' ? 'The deposit belongs to the customer. Return it after the rental, or use it for what they owe.' : 'Paying in parts? Enter what you received now; the rest stays open.' ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label d-block">Payment method</label>
                <div class="btn-group w-100" role="group">
                    <?php foreach (payment_methods() as $key => $label): ?>
                        <input type="radio" class="btn-check" name="method" id="m_<?= $key ?>" value="<?= $key ?>" <?= $form['method'] === $key ? 'checked' : '' ?>>
                        <label class="btn btn-outline-primary" for="m_<?= $key ?>"><?= e($label) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="paid_at">Paid at</label>
                <input class="form-control" type="datetime-local" id="paid_at" name="paid_at" value="<?= e($form['paid_at']) ?>" required>
            </div>
            <div class="mb-3">
                <?php if ($customerProof): ?>
                    <div class="alert alert-info py-2">
                        The customer uploaded a payment screenshot<?= $onlineReq['proof_at'] ? ' on ' . e(format_dt_short($onlineReq['proof_at'])) : '' ?>:
                        <a href="<?= e(upload_url($customerProof)) ?>" target="_blank" rel="noopener">view it</a>. Check it arrived in the account before confirming.
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" id="use_customer_proof" name="use_customer_proof" checked>
                            <label class="form-check-label" for="use_customer_proof">Use it as the payment proof</label>
                        </div>
                    </div>
                <?php endif; ?>
                <label class="form-label" for="proof">Payment proof <span class="optional">(optional)</span></label>
                <input class="form-control" type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf">
                <div class="form-text">Receipt or transfer screenshot. JPG, PNG, WEBP or PDF, max 5 MB.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="note">Note <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="note" name="note" rows="2"><?= e($form['note']) ?></textarea>
            </div>
            <button class="btn btn-primary btn-lg w-100"><?= $kind === 'deposit' ? 'Record deposit' : 'Record payment' ?></button>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
