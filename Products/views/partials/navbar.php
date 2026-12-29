<?php
$user = currentUser();
$curLang = currentLang();
$currentUri = $_SERVER['REQUEST_URI'] ?? moduleUrl('Products', 'views/FrontOffice/index.php');
$loginUrl = moduleUrl('Users', 'views/FrontOffice/login.php', ($validNext = validateRedirectTarget($currentUri)) ? ['next' => $validNext] : []);
$registerUrl = moduleUrl('Users', 'views/FrontOffice/register.php', ($validNext = validateRedirectTarget($currentUri)) ? ['next' => $validNext] : []);
?>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="brand">
            <img src="<?= e(assetUrl('img/logo.png')) ?>" alt="<?= e(t('app_name')) ?>" class="brand-logo">
            <span style="font-size:0.78rem;font-weight:600;color:var(--secondary);margin-inline-start:4px;">· <?= e(t('nav_products')) ?></span>
        </a>

        <nav>
            <ul class="nav-links" data-nav-links>
                <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="<?= (str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'views/FrontOffice/index.php') && empty($_GET['seasonal'])) ? 'active' : '' ?>"><?= e(t('nav_products')) ?></a></li>
                <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/producers.php')) ?>" class="<?= str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'views/FrontOffice/producers.php') ? 'active' : '' ?>"><?= e(t('nav_producers')) ?></a></li>
                <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php', ['seasonal' => 1])) ?>" class="<?= (str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'views/FrontOffice/index.php') && !empty($_GET['seasonal'])) ? 'active' : '' ?>"><?= e(t('nav_seasonal')) ?></a></li>
                <?php if ((isProducer() || isAdmin())): ?>
                    <li><a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php')) ?>" class="<?= str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'views/FrontOffice/manage.php') ? 'active' : '' ?>"><?= e(t('nav_manage_products')) ?></a></li>
                <?php endif; ?>
                <?php if (isAdmin()): ?>
                    <li><a href="<?= e(moduleUrl('Products', 'views/BackOffice/index.php')) ?>" class="<?= str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'views/BackOffice/index.php') ? 'active' : '' ?>"><?= e(t('nav_admin')) ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="nav-actions">
            <div class="lang-switcher" role="group" aria-label="Language">
                <a href="<?= e(langSwitchUrl('fr')) ?>" class="<?= $curLang === 'fr' ? 'active' : '' ?>">FR</a>
                <a href="<?= e(langSwitchUrl('en')) ?>" class="<?= $curLang === 'en' ? 'active' : '' ?>">EN</a>
                <a href="<?= e(langSwitchUrl('ar')) ?>" class="<?= $curLang === 'ar' ? 'active' : '' ?>">AR</a>
            </div>

            <?php if ($user): ?>
                <div class="user-menu">
                    <button type="button" class="user-menu-btn" data-user-toggle aria-expanded="false">
                        <span class="user-avatar-sm">
                            <?php if ($img = mediaUrl($user['profile_image'] ?? null)): ?>
                                <img src="<?= e($img) ?>" alt="<?= e($user['full_name']) ?>">
                            <?php else: ?>
                                <?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?>
                            <?php endif; ?>
                        </span>
                        <span><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                    </button>
                    <div class="user-dropdown" data-user-dropdown>
                        <div style="padding:8px 12px 6px;">
                            <div style="font-weight:700;color:var(--primary);font-size:0.9rem;"><?= e($user['full_name']) ?></div>
                            <div style="font-size:0.78rem;color:var(--text-muted);"><?= e(tRole($user['role_name'])) ?></div>
                        </div>
                        <div class="divider"></div>
                        <?php if (isProducer() || isAdmin()): ?>
                            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php')) ?>">🌾 <?= e(t('nav_manage_products')) ?></a>
                        <?php endif; ?>
                        <?php if (isAdmin()): ?>
                            <a href="<?= e(moduleUrl('Products', 'views/BackOffice/index.php')) ?>">🛡️ <?= e(t('admin_panel')) ?></a>
                        <?php endif; ?>
                        <div class="divider"></div>
                        <form method="post" action="<?= e(moduleUrl('Users', 'views/FrontOffice/logout.php')) ?>">
                            <?= csrfField() ?>
                            <button type="submit">🚪 <?= e(t('nav_logout')) ?></button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e($loginUrl) ?>" class="btn btn-outline btn-sm"><?= e(t('nav_login')) ?></a>
                <a href="<?= e($registerUrl) ?>" class="btn btn-primary btn-sm"><?= e(t('nav_register')) ?></a>
            <?php endif; ?>

            <button type="button" class="nav-toggle" data-nav-toggle aria-label="Menu" aria-expanded="false">☰</button>
        </div>
    </div>
</header>