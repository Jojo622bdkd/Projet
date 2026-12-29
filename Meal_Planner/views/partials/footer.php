<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand" style="color:#fff;margin-bottom:10px;">
                    <span class="brand-mark">📅</span>
                    <span><?= e(t('app_name')) ?> · <?= e(t('nav_meal_planner')) ?></span>
                </div>
                <p style="color:rgba(255,255,255,0.75);font-size:0.9rem;"><?= e(t('footer_desc')) ?></p>
            </div>
            <div>
                <h4><?= e(t('nav_meal_planner')) ?></h4>
                <ul>
                    <li><a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_meal_planner')) ?></a></li>
                    <?php if (isAdmin()): ?>
                        <li><a href="<?= e(moduleUrl('Meal_Planner', 'views/BackOffice/index.php')) ?>"><?= e(t('nav_admin')) ?></a></li>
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
<script src="<?= e(assetUrl('js/app.js')) ?>"></script>
</body>
</html>