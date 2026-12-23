<?php
    require APP_ROOT . '/views/layout/header.php';
    ?>
    <div class="pub-wrap">
        <?= public_flashes() ?>
        <div class="card"><div class="card-body">
            <h1 class="page-title mb-2">Online booking is not open</h1>
            <p class="mb-0">Please book at the counter<?= setting('business_whatsapp') !== '' ? ' or message us on WhatsApp' : '' ?>.</p>
            <?php if (setting('business_whatsapp') !== ''): ?>
                <a class="btn btn-whatsapp mt-3" href="<?= e(wa_link(setting('business_whatsapp'))) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp us</a>
            <?php endif; ?>
        </div></div>
    </div>
    <?php
    require APP_ROOT . '/views/layout/footer.php';
