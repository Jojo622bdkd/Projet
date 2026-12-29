<footer class="footer">
    <div class="container">
        <div class="footer-grid footer-grid-3">
            <div>
                <div class="brand" style="color:#fff;margin-bottom:12px;">
                    <span class="brand-logo-wrap"><img src="<?= e(assetUrl('img/logo.png')) ?>" alt="<?= e(t('app_name')) ?>" class="brand-logo"></span>
                </div>
                <p style="color:rgba(255,255,255,0.74);font-size:0.9rem;max-width:380px;"><?= e(t('footer_desc')) ?></p>
            </div>
            <div>
                <h4><?= e(t('footer_modules')) ?></h4>
                <ul>
                    <li><a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_recipes')) ?></a></li>
                    <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_products')) ?></a></li>
                    <li><a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_inventory')) ?></a></li>
                    <li><a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_meal_planner')) ?></a></li>
                    <li><a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_anti_waste')) ?></a></li>
                </ul>
            </div>
            <div>
                <h4><?= e(t('footer_account')) ?></h4>
                <ul>
                    <li><a href="<?= e(moduleUrl('Users', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_home')) ?></a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="<?= e(moduleUrl('Users', 'views/FrontOffice/profile.php')) ?>"><?= e(t('nav_profile')) ?></a></li>
                    <?php else: ?>
                        <li><a href="<?= e(moduleUrl('Users', 'views/FrontOffice/login.php')) ?>"><?= e(t('nav_login')) ?></a></li>
                        <li><a href="<?= e(moduleUrl('Users', 'views/FrontOffice/register.php')) ?>"><?= e(t('nav_register')) ?></a></li>
                    <?php endif; ?>
                    <?php if (isAdmin()): ?>
                        <li><a href="<?= e(moduleUrl('Users', 'views/BackOffice/index.php')) ?>"><?= e(t('nav_admin')) ?></a></li>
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
