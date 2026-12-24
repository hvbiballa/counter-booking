<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('bookings/view.php?id=' . $id)) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title">Car returned</h1>
</div>

<div class="card">
    <div class="card-body">
        <p class="mb-3">
            <strong><?= e($b['full_name']) ?></strong> returns <strong><?= e($b['nickname']) ?></strong> <span class="plate"><?= e($b['plate_no']) ?></span><br>
            <small class="text-body-secondary">Pickup mileage: <?= number_format((int) $b['mileage_pickup']) ?> km. Due back <?= e(format_dt_short($b['return_at'])) ?></small>
        </p>
        <?= error_box($errors) ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="returned_at">Car came back at</label>
                <input class="form-control" type="datetime-local" id="returned_at" name="returned_at" value="<?= e($returnedRaw) ?>" max="<?= e(date('Y-m-d\TH:i', strtotime('+5 minutes'))) ?>" required>
                <div class="form-text">Due <?= e(format_dt_short($b['return_at'])) ?>. Change this if you're recording the return later.<?= $lateAuto ? ' Late fees (' . money($rates['late']) . ' per full hour) and extra-km fees are added automatically.' : ' Extra-km fees are added automatically.' ?></div>
            </div>
            <?php if ($place !== ''): ?><div class="mb-3"><?= place_field('return_place', 'Returned to', $place) ?></div><?php endif; ?>
            <div class="mb-3">
                <label class="form-label" for="mileage_return">Mileage at return (km)</label>
                <input class="form-control form-control-lg" id="mileage_return" name="mileage_return" value="<?= e($mileage) ?>" inputmode="numeric" required autofocus>
                <div class="form-text">Distance allowance: <?= $allowance !== null ? number_format($allowance) . ' km' : '–' ?> for <?= (int) $b['duration_hours'] ?>h.</div>
                <div id="distPreview" class="alert py-2 mt-2 mb-0" aria-live="polite" hidden></div>
            </div>
            <div class="mb-3">
                <label class="form-label d-block">How did it go? <span class="optional">(tap all that apply)</span></label>
                <?php if ($preTags): ?>
                    <div class="small text-body-secondary mb-1">Marked at handover: <?= tag_badges($preTags) ?></div>
                <?php endif; ?>
                <?= tag_chips_input(booking_tag_keys('return'), $tags) ?>
                <div class="form-text">Due back <?= e(format_dt_short($b['return_at'])) ?>.</div>
            </div>
            <div class="mb-3">
                <label class="form-label d-block">How was this customer?</label>
                <div class="form-text mt-0 mb-1">Set by the chips above (starts at <?= RATING_BASE ?>★). Tap a star to change it yourself.</div>
                <div class="rating-input" id="ratingInput" data-base="<?= RATING_BASE + tag_stars($preTags) ?>">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>" <?= $rating === (string) $i ? 'checked' : '' ?>>
                        <label for="r<?= $i ?>" data-v="<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><i class="bi bi-star-fill"></i></label>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="photos">Photos of the car <?= $minPhotos ? '<span class="text-danger">(at least ' . $minPhotos . ')</span>' : '<span class="optional">(optional)</span>' ?></label>
                <input class="form-control" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple capture="environment">
                <div class="form-text">Front, back, both sides, fuel gauge and any new damage.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="comments">Comments <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="comments" name="comments" rows="3"><?= e($comments) ?></textarea>
            </div>
            <button class="btn btn-primary btn-lg w-100">Complete booking</button>
        </form>
    </div>
</div>
<script>
(function () {
    const box = document.getElementById('ratingInput');
    const paint = () => {
        const checked = box.querySelector('input:checked');
        const v = checked ? +checked.value : 0;
        box.querySelectorAll('label').forEach(l => l.classList.toggle('on', +l.dataset.v <= v));
    };
    // Stars follow the chips: base (incl. handover chips) + chosen chips, plus any change staff make by tapping a star.
    const base = parseInt(box.dataset.base, 10);
    const chips = document.querySelectorAll('.tag-input input[type=checkbox]');
    const fromChips = () => base + Array.from(chips).reduce((s, c) => s + (c.checked ? parseInt(c.dataset.stars, 10) : 0), 0);
    const current = () => { const c = box.querySelector('input:checked'); return c ? +c.value : fromChips(); };
    const clamp = (v) => Math.max(1, Math.min(5, v));
    let manual = current() - clamp(fromChips());
    const setStars = () => {
        const v = clamp(clamp(fromChips()) + manual);
        box.querySelector('#r' + v).checked = true;
        paint();
    };
    box.addEventListener('change', () => { manual = current() - clamp(fromChips()); paint(); });
    chips.forEach(c => c.addEventListener('change', setStars));
    paint();

    // Live distance check while typing the return mileage.
    const out = <?= (int) $b['mileage_pickup'] ?>, hours = <?= max(1, (int) $b['duration_hours']) ?>, allow = <?= json_encode($allowance) ?>;
    const tierKm = <?= (int) $rates['first'] ?>, rate1 = <?= (float) $rates['rate1'] ?>, rate2 = <?= (float) $rates['rate2'] ?>;
    const input = document.getElementById('mileage_return'), prev = document.getElementById('distPreview');
    const show = () => {
        const back = parseInt(input.value.replace(/[^0-9]/g, ''), 10);
        if (isNaN(back) || back < out) { prev.hidden = true; return; }
        const km = back - out, avg = (km / hours).toFixed(1);
        let text = km.toLocaleString('en-MY') + ' km driven, ' + avg + ' km/h average.';
        let cls = 'alert-success';
        if (allow !== null) {
            if (km > allow) {
                const over = km - allow, t1 = Math.min(over, tierKm), t2 = Math.max(0, over - tierKm);
                const fee = t1 * rate1 + t2 * rate2;
                text += ' Over the allowance by ' + over.toLocaleString('en-MY') + ' km: extra km charge RM' + fee.toFixed(2) + '.';
                cls = 'alert-danger';
            }
            else { text += ' Within the allowance (' + (allow - km).toLocaleString('en-MY') + ' km to spare).'; }
        }
        prev.className = 'alert py-2 mt-2 mb-0 ' + cls;
        prev.textContent = text;
        prev.hidden = false;
    };
    input.addEventListener('input', show);
    show();
})();
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
