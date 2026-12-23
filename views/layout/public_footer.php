</main>
<?php $fWa = setting('business_whatsapp'); $fTel = setting('business_phone'); ?>
<footer class="site-foot no-print">
    <div class="site-in">
        <div>
            <div class="foot-brand"><?= brand_logo('#ffffff') ?></div>
            <?php if (setting('business_address') !== ''): ?><p><?= e(setting('business_address')) ?></p><?php endif; ?>
            <?php if (setting('opening_hours') !== ''): ?><p class="pre"><?= e(setting('opening_hours')) ?></p><?php endif; ?>
        </div>
        <nav aria-label="Footer">
            <?php if (online_enabled()): ?>
                <a href="<?= e(url('book.php')) ?>">Book a car</a>
                <a href="<?= e(url(current_customer() ? 'my/index.php' : 'my/login.php')) ?>"><?= current_customer() ? 'My bookings' : 'Log in' ?></a>
                <?php if (!current_customer()): ?><a href="<?= e(url('my/signup.php')) ?>">Create an account</a><?php endif; ?>
            <?php endif; ?>
            <?php if (setting_on('home_show_prices')): ?><a href="<?= e(url('')) ?>#prices">Prices</a><?php endif; ?>
            <a href="<?= e(url('terms.php')) ?>">Terms of use</a>
        </nav>
        <nav aria-label="Contact">
            <?php if ($fTel !== ''): ?><a href="<?= e(tel_link($fTel)) ?>"><?= e($fTel) ?></a><?php endif; ?>
            <?php if ($fWa !== ''): ?><a href="<?= e(wa_link($fWa)) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
            <?php if (setting('business_email') !== ''): ?><a href="mailto:<?= e(setting('business_email')) ?>"><?= e(setting('business_email')) ?></a><?php endif; ?>
            <?php foreach (['instagram_url' => 'Instagram', 'facebook_url' => 'Facebook', 'tiktok_url' => 'TikTok'] as $k => $l): if ($u = safe_link(setting($k))): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener"><?= $l ?></a><?php endif; endforeach; ?>
        </nav>
    </div>
    <div class="site-in site-legal">© <?= date('Y') ?> <?= e(business_name()) ?></div>
</footer>
<script src="<?= e(url('assets/vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/app.js?v=' . APP_VERSION)) ?>"></script>
<script src="<?= e(url('assets/site.js?v=' . APP_VERSION)) ?>"></script>
</body>
</html>
