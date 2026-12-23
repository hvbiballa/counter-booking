<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). How customers can pay before they return the car.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Paying online</h2>
        <p class="small text-body-secondary">Optional. Most customers pay when they return the car.</p>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="duitnow_qr">DuitNow QR <span class="optional">(image)</span></label>
                <?php if ($s['duitnow_qr_file']): ?>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="<?= e(upload_url($s['duitnow_qr_file'])) ?>" alt="Current DuitNow QR" style="width:96px;height:96px;object-fit:contain;border:1px solid var(--line);border-radius:6px">
                        <div class="form-check"><input class="form-check-input" type="checkbox" id="remove_qr" name="remove_qr"><label class="form-check-label" for="remove_qr">Remove</label></div>
                    </div>
                <?php endif; ?>
                <input class="form-control" type="file" id="duitnow_qr" name="duitnow_qr" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">Your personal or business DuitNow QR from your banking app. Customers scan it to pay online.</div>
            </div>
            <div class="col-12"><label class="form-label" for="payment_details">Payment details <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="payment_details" name="payment_details" rows="3" placeholder="e.g. Maybank 1234 5678 9012 (Ahmad bin Ali)"><?= $val('payment_details') ?></textarea>
                <div class="form-text">Shown next to the QR and in payment messages.</div></div>
        </div>
    </div></div>
