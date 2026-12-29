<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/UsersController.php';

$controller = new UsersController();
$user = currentUser();
$pageTitle = t('nav_home');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <h1><?= e(t('app_name')) ?> — <?= e(t('nav_profile')) ?></h1>
            <p class="mt-2"><?= e(t('home_mod_profile_desc')) ?></p>
            <div class="hero-actions">
                <?php if ($user): ?>
                    <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/profile.php')) ?>" class="btn btn-fresh btn-lg">👤 <?= e(t('nav_profile')) ?></a>
                    <?php if (isAdmin()): ?>
                        <a href="<?= e(moduleUrl('Users', 'views/BackOffice/index.php')) ?>" class="btn btn-ghost btn-lg">🛡️ <?= e(t('admin_users_title')) ?></a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/login.php')) ?>" class="btn btn-fresh btn-lg"><?= e(t('nav_login')) ?></a>
                    <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/register.php')) ?>" class="btn btn-ghost btn-lg"><?= e(t('nav_register')) ?></a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-card">
            <h3 style="color:#fff;margin-bottom:8px;">👤 <?= e($user ? $user['full_name'] : t('auth_login_title')) ?></h3>
            <?php if ($user): ?>
                <p style="font-size:0.92rem;color:rgba(255,255,255,0.9);margin-bottom:6px;"><?= e($user['email']) ?></p>
                <span class="badge badge-green"><?= e(tRole($user['role_name'])) ?></span>
            <?php else: ?>
                <p style="font-size:0.9rem;color:rgba(255,255,255,0.85);"><?= e(t('auth_register_sub')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<main class="page-main">
    <div class="container">
        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="grid grid-2">
            <?php if ($user): ?>
                <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/profile.php')) ?>" class="card card-hover">
                    <div class="card-body">
                        <div class="stat-icon mb-2">👤</div>
                        <h3><?= e(t('profile_title')) ?></h3>
                        <p class="mt-1"><?= e(t('profile_update_info')) ?> · <?= e(t('profile_change_password')) ?></p>
                    </div>
                </a>
                <?php if (isAdmin()): ?>
                    <a href="<?= e(moduleUrl('Users', 'views/BackOffice/index.php')) ?>" class="card card-hover">
                        <div class="card-body">
                            <div class="stat-icon mb-2">🛡️</div>
                            <h3><?= e(t('admin_users_title')) ?></h3>
                            <p class="mt-1"><?= e(t('admin_users_sub')) ?></p>
                        </div>
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/login.php')) ?>" class="card card-hover">
                    <div class="card-body">
                        <div class="stat-icon mb-2">🔐</div>
                        <h3><?= e(t('auth_login_title')) ?></h3>
                        <p class="mt-1"><?= e(t('auth_login_sub')) ?></p>
                    </div>
                </a>
                <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/register.php')) ?>" class="card card-hover">
                    <div class="card-body">
                        <div class="stat-icon mb-2">✨</div>
                        <h3><?= e(t('auth_register_title')) ?></h3>
                        <p class="mt-1"><?= e(t('auth_register_sub')) ?></p>
                    </div>
                </a>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
