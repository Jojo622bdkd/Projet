<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand" style="color:#fff;margin-bottom:10px;">
                    <span class="brand-logo-wrap"><img src="<?= e(assetUrl('img/logo.png')) ?>" alt="<?= e(t('app_name')) ?>" class="brand-logo"></span>
                    <span style="font-size:0.86rem;font-weight:600;opacity:0.88;">· <?= e(t('nav_products')) ?></span>
                </div>
                <p style="color:rgba(255,255,255,0.75);font-size:0.9rem;"><?= e(t('footer_desc')) ?></p>
            </div>
            <div>
                <h4><?= e(t('nav_products')) ?></h4>
                <ul>
                    <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_products')) ?></a></li>
                    <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/producers.php')) ?>"><?= e(t('nav_producers')) ?></a></li>
                    <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php', ['seasonal' => 1])) ?>"><?= e(t('nav_seasonal')) ?></a></li>
                    <?php if ((isProducer() || isAdmin())): ?>
                        <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php')) ?>"><?= e(t('nav_manage_products')) ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e(t('app_name')) ?>. <?= e(t('footer_rights')) ?></span>
            <span><?= e(t('app_tagline')) ?></span>
        </div>
    </div>
</footer>
<?php
    // Keep shared UI interactions in sync with the current module assets.
    $jsFile = NUTRITUNSI_MODULE_DIR . '/views/assets/js/app.js';
    $jsVersion = is_file($jsFile) ? (string) filemtime($jsFile) : (string) time();
    ?>
    <script src="<?= e(assetUrl('js/app.js') . '?v=' . rawurlencode($jsVersion)) ?>" defer></script>
</body>
</html>