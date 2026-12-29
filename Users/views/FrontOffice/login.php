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
$error = $controller->handleLogin();

// Explicit ?next= takes precedence; if explicitly invalid, clear any stale session redirect.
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
$registerLink = moduleUrl('Users', 'views/FrontOffice/register.php', $next !== '' ? ['next' => $next] : []);
$pageTitle = t('nav_login');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-3">
            <img src="<?= e(assetUrl('img/logo.png')) ?>" alt="<?= e(t('app_name')) ?>" class="brand-logo brand-logo-lg">
            <h2 style="margin-bottom:6px;"><?= e(t('auth_login_title')) ?></h2>
            <p><?= e(t('auth_login_sub')) ?></p>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>
        <?php if ($error): ?>
            <div class="alert alert-error mb-2"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-group">
                <label class="form-label" for="email"><?= e(t('auth_email')) ?></label>
                <input class="form-control" type="email" id="email" name="email" required value="<?= e(inputStr($_POST, 'email')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password"><?= e(t('auth_password')) ?></label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:8px;"><?= e(t('nav_login')) ?></button>
        </form>

        <p class="text-center mt-2" style="font-size:0.9rem;">
            <?= e(t('auth_no_account')) ?>
            <a href="<?= e($registerLink) ?>" style="color:var(--primary);font-weight:600;"><?= e(t('nav_register')) ?></a>
        </p>

        <div class="demo-box">
            <strong><?= e(t('auth_demo_accounts')) ?>:</strong><br>
            Admin: <code>admin@nutritunsi.tn</code> / <code>Admin@2026</code><br>
            User: <code>user@nutritunsi.tn</code> / <code>User@2026</code><br>
            Producer: <code>producer@nutritunsi.tn</code> / <code>Producer@2026</code>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
