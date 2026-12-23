<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-1">
    <a href="<?= e(url('terms.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to terms"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title flex-grow-1">Edit terms of use</h1>
    <a href="<?= e(url('terms/history.php')) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history" aria-hidden="true"></i>History</a>
</div>
<p class="text-body-secondary small mb-3">Last saved <?= e(format_dt_short($currentTerms['created_at'])) ?>. Saving creates a new version; older versions stay in the history and can be restored.</p>

<details class="card mb-3">
    <summary class="card-body py-2 fw-semibold">How to format the text</summary>
    <div class="card-body pt-0 small">
        <ul class="mb-0">
            <li>Leave an empty line to start a new paragraph.</li>
            <li>Start a line with <code>- </code> to make a bullet point.</li>
            <li>Put <code>**two stars**</code> around words to make them bold.</li>
            <li><code>{{price_table}}</code> on its own line shows the current price and distance table. It updates by itself when prices change.</li>
            <li><code>{{business}}</code> shows the business name (<?= e(terms_business()) ?>). <code>{{payment_methods}}</code> lists the accepted payment methods.</li>
            <li>A first section titled <strong>In short</strong> is shown as a highlighted summary at the top.</li>
        </ul>
    </div>
</details>

<?= error_box($errors) ?>

<form method="post" id="termsForm">
    <?= csrf_field() ?>
    <div id="sections">
        <?php foreach ($sections as $s): ?>
            <div class="card mb-2 sec-card">
                <div class="card-body">
                    <div class="d-flex gap-2 align-items-center mb-2">
                        <span class="sec-num fw-semibold text-body-secondary"></span>
                        <input class="form-control" name="title[]" value="<?= e($s['title']) ?>" placeholder="Section title" aria-label="Section title">
                        <div class="sec-tools d-flex gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-move="-1" aria-label="Move up"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-move="1" aria-label="Move down"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
                            <button type="button" class="btn btn-outline-danger btn-sm" data-remove aria-label="Remove section"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <textarea class="form-control" name="body[]" rows="6" aria-label="Section text"><?= e($s['body']) ?></textarea>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-outline-primary w-100 mb-3" id="addSection"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add section</button>

    <div class="card mb-3"><div class="card-body">
        <label class="form-label" for="note">What did you change?</label>
        <input class="form-control" id="note" name="note" value="<?= e($note) ?>" maxlength="200" placeholder="e.g. Added fuel policy" required>
    </div></div>

    <button class="btn btn-primary btn-lg w-100 mb-4">Save new version</button>
</form>

<template id="sectionTpl">
    <div class="card mb-2 sec-card">
        <div class="card-body">
            <div class="d-flex gap-2 align-items-center mb-2">
                <span class="sec-num fw-semibold text-body-secondary"></span>
                <input class="form-control" name="title[]" placeholder="Section title" aria-label="Section title">
                <div class="sec-tools d-flex gap-1">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-move="-1" aria-label="Move up"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-move="1" aria-label="Move down"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-remove aria-label="Remove section"><i class="bi bi-trash" aria-hidden="true"></i></button>
                </div>
            </div>
            <textarea class="form-control" name="body[]" rows="6" aria-label="Section text"></textarea>
        </div>
    </div>
</template>

<script>
(function () {
    const list = document.getElementById('sections');
    let dirty = false;
    const number = () => {
        let n = 0;
        list.querySelectorAll('.sec-card').forEach((card, i) => {
            const title = card.querySelector('input').value.trim().toLowerCase();
            card.querySelector('.sec-num').textContent = (i === 0 && title === 'in short') ? '★' : String(++n);
        });
    };
    list.addEventListener('click', function (ev) {
        const btn = ev.target.closest('button');
        if (!btn) return;
        const card = btn.closest('.sec-card');
        if (btn.hasAttribute('data-remove')) {
            const t = card.querySelector('input').value.trim() || 'this section';
            if (window.confirm('Remove "' + t + '"?')) { card.remove(); dirty = true; }
        } else if (btn.dataset.move === '-1' && card.previousElementSibling) {
            list.insertBefore(card, card.previousElementSibling); dirty = true;
        } else if (btn.dataset.move === '1' && card.nextElementSibling) {
            list.insertBefore(card.nextElementSibling, card); dirty = true;
        }
        number();
        btn.focus();
    });
    document.getElementById('addSection').addEventListener('click', function () {
        list.appendChild(document.getElementById('sectionTpl').content.cloneNode(true));
        number();
        list.lastElementChild.querySelector('input').focus();
    });
    list.addEventListener('input', () => { dirty = true; number(); });
    document.getElementById('termsForm').addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    number();
})();
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
