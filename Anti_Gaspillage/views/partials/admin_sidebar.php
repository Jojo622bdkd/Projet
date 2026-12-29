<?php
$curLang = currentLang();
$user = currentUser();
?>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/BackOffice/index.php')) ?>" class="admin-brand">
            <span class="brand-logo-wrap"><img src="<?= e(assetUrl('img/logo.png')) ?>" alt="<?= e(t('app_name')) ?>" class="brand-logo"></span>
            <span class="badge">Admin</span>
        </a>

        <nav class="admin-nav">
            <div class="admin-nav-label"><?= e(t('nav_anti_waste')) ?></div>
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/BackOffice/index.php')) ?>" class="active">♻️ <?= e(t('waste_admin_title')) ?></a>
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>">🌐 <?= e(t('front_office')) ?></a>
        </nav>

        <div class="admin-sidebar-footer">
            <div class="lang-switcher" style="align-self:flex-start;">
                <a href="<?= e(langSwitchUrl('fr')) ?>" class="<?= $curLang === 'fr' ? 'active' : '' ?>">FR</a>
                <a href="<?= e(langSwitchUrl('en')) ?>" class="<?= $curLang === 'en' ? 'active' : '' ?>">EN</a>
                <a href="<?= e(langSwitchUrl('ar')) ?>" class="<?= $curLang === 'ar' ? 'active' : '' ?>">AR</a>
            </div>
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>" class="btn btn-ghost btn-sm" style="justify-content:flex-start;">🌐 <?= e(t('front_office')) ?></a>
            <form method="post" action="<?= e(moduleUrl('Users', 'views/FrontOffice/logout.php')) ?>">
                <?= csrfField() ?>
                <button type="submit" class="btn btn-danger btn-sm" style="width:100%;justify-content:flex-start;">🚪 <?= e(t('nav_logout')) ?></button>
            </form>
        </div>
    </aside>

    <main class="admin-content">
        <div class="admin-topbar">
            <div>
                <h2 style="font-size:1.35rem;"><?= e($adminHeading ?? t('waste_admin_title')) ?></h2>
                <?php if (!empty($adminSubheading)): ?>
                    <p style="font-size:0.88rem;margin:0;"><?= e($adminSubheading) ?></p>
                <?php endif; ?>
            </div>
            <div class="flex-gap">
                <span class="badge badge-green">🛡️ <?= e($user['full_name'] ?? '') ?></span>
            </div>
        </div>
        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>