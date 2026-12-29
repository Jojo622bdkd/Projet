<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/UsersController.php';

requireLogin();
$controller = new UsersController();
$controller->handleProfileActions(currentUserId());
$profile = $controller->getUser(currentUserId());
$pageTitle = t('profile_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="profile-header-card">
            <div class="profile-avatar-lg">
                <?php if ($pImg = mediaUrl($profile['profile_image'] ?? null)): ?>
                    <img src="<?= e($pImg) ?>" alt="<?= e($profile['full_name']) ?>">
                <?php else: ?>
                    <?= e(mb_strtoupper(mb_substr($profile['full_name'], 0, 1))) ?>
                <?php endif; ?>
            </div>
            <div>
                <h1 style="font-size:clamp(1.45rem,2.4vw,1.9rem);margin-bottom:6px;"><?= e($profile['full_name']) ?></h1>
                <div class="flex-gap">
                    <span class="badge badge-green"><?= e(tRole($profile['role_name'])) ?></span>
                    <span class="text-muted" style="font-size:0.9rem;"><?= e($profile['email']) ?></span>
                </div>
            </div>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="grid grid-2">
            <div class="form-card">
                <h3 style="margin-bottom:4px;"><?= e(t('profile_update_info')) ?></h3>
                <p class="mb-2" style="font-size:0.88rem;"><?= e(t('profile_subtitle')) ?></p>
                <form method="post" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-group">
                        <label class="form-label" for="full_name"><?= e(t('auth_full_name')) ?></label>
                        <input class="form-control" type="text" id="full_name" name="full_name" required value="<?= e($profile['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="phone"><?= e(t('auth_phone')) ?></label>
                        <input class="form-control" type="text" id="phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="address"><?= e(t('auth_address')) ?></label>
                        <input class="form-control" type="text" id="address" name="address" value="<?= e($profile['address'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="profile_image"><?= e(t('image')) ?></label>
                        <input class="form-control" type="file" id="profile_image" name="profile_image" accept="image/*">
                        <div class="form-help"><?= e(t('upload_image_hint')) ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
                </form>
            </div>

            <div class="form-card">
                <h3 style="margin-bottom:4px;"><?= e(t('profile_change_password')) ?></h3>
                <p class="mb-2" style="font-size:0.88rem;"><?= e(t('profile_security_sub')) ?></p>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label class="form-label" for="current_password"><?= e(t('profile_current_password')) ?></label>
                        <input class="form-control" type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="new_password"><?= e(t('profile_new_password')) ?></label>
                        <input class="form-control" type="password" id="new_password" name="new_password" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm_password"><?= e(t('auth_password_confirm')) ?></label>
                        <input class="form-control" type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-secondary"><?= e(t('save')) ?></button>
                </form>
            </div>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
