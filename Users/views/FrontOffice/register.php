<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/UsersController.php';

if (isLoggedIn()) {
    $rawNext = inputStr($_GET, 'next', (string)($_SESSION['redirect_after_login'] ?? ''));
    unset($_SESSION['redirect_after_login']);
    redirect(resolvePostLoginRedirect($rawNext !== '' ? $rawNext : null, (string)currentUserRole()));
}

$controller = new UsersController();
$error = $controller->handleRegister();
$publicRoles = $controller->getPublicRoles();

if (isset($_GET['next'])) {
    $validated = validateRedirectTarget(inputStr($_GET, 'next'));
    if ($validated !== null) {
        $next = $validated;
        $_SESSION['redirect_after_login'] = $validated;
    } else {
        $next = '';
        unset($_SESSION['redirect_after_login']);
    }
} else {
    $next = validateRedirectTarget($_SESSION['redirect_after_login'] ?? null) ?? '';
    if ($next === '') {
        unset($_SESSION['redirect_after_login']);
    }
}
$loginLink = moduleUrl('Users', 'views/FrontOffice/login.php', $next !== '' ? ['next' => $next] : []);
$pageTitle = t('nav_register');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="auth-wrapper">
    <div class="auth-card wide">
        <div class="text-center mb-3">
            <img src="<?= e(assetUrl('img/logo.png')) ?>" alt="<?= e(t('app_name')) ?>" class="brand-logo brand-logo-lg">
            <h2 style="margin-bottom:6px;"><?= e(t('auth_register_title')) ?></h2>
            <p><?= e(t('auth_register_sub')) ?></p>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>
        <?php if ($error): ?>
            <div class="alert alert-error mb-2"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label" for="role_id"><?= e(t('auth_account_type')) ?></label>
                    <select class="form-control" id="role_id" name="role_id" required>
                        <?php foreach ($publicRoles as $r): ?>
                            <option value="<?= (int)$r['id'] ?>" data-role-name="<?= e($r['name']) ?>" <?= inputInt($_POST, 'role_id') === (int)$r['id'] ? 'selected' : '' ?>>
                                <?= e(tRole($r['name'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="full_name"><?= e(t('auth_full_name')) ?></label>
                    <input class="form-control" type="text" id="full_name" name="full_name" required value="<?= e(inputStr($_POST, 'full_name')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email"><?= e(t('auth_email')) ?></label>
                    <input class="form-control" type="email" id="email" name="email" required value="<?= e(inputStr($_POST, 'email')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone"><?= e(t('auth_phone')) ?> (<?= e(t('optional')) ?>)</label>
                    <input class="form-control" type="text" id="phone" name="phone" value="<?= e(inputStr($_POST, 'phone')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="address"><?= e(t('auth_address')) ?> (<?= e(t('optional')) ?>)</label>
                    <input class="form-control" type="text" id="address" name="address" value="<?= e(inputStr($_POST, 'address')) ?>">
                </div>

                <div class="form-group producer-only" style="display:none;">
                    <label class="form-label" for="business_name"><?= e(t('auth_business_name')) ?></label>
                    <input class="form-control" type="text" id="business_name" name="business_name" value="<?= e(inputStr($_POST, 'business_name')) ?>">
                </div>

                <div class="form-group producer-only" style="display:none;">
                    <label class="form-label" for="city"><?= e(t('auth_city')) ?></label>
                    <input class="form-control" type="text" id="city" name="city" value="<?= e(inputStr($_POST, 'city', 'Tunis')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password"><?= e(t('auth_password')) ?></label>
                    <input class="form-control" type="password" id="password" name="password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirm"><?= e(t('auth_password_confirm')) ?></label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="6" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:8px;"><?= e(t('nav_register')) ?></button>
        </form>

        <p class="text-center mt-2" style="font-size:0.9rem;">
            <?= e(t('auth_have_account')) ?>
            <a href="<?= e($loginLink) ?>" style="color:var(--primary);font-weight:600;"><?= e(t('nav_login')) ?></a>
        </p>
    </div>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('role_id');
    const toggle = () => {
        const opt = sel.options[sel.selectedIndex];
        const isProd = opt && opt.getAttribute('data-role-name') === 'Partner Producer';
        document.querySelectorAll('.producer-only').forEach(el => el.style.display = isProd ? '' : 'none');
    };
    sel.addEventListener('change', toggle);
    toggle();
});
</script>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
