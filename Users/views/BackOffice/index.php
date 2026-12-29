<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/UsersController.php';

requireRole([ROLE_ADMIN]);
$controller = new UsersController();
$controller->handleAdminActions();
$data = $controller->getAdminData();

$pageTitle = t('admin_users_title');
$adminHeading = t('admin_users_title');
$adminSubheading = t('admin_users_sub');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_sidebar.php';
?>
<div class="grid grid-3 mb-3">
    <div class="stat-card">
        <div>
            <div class="stat-value"><?= count($data['users']) ?></div>
            <div class="stat-label"><?= e(t('admin_total_users')) ?></div>
        </div>
        <div class="stat-icon">👥</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-value"><?= count(array_filter($data['users'], fn($u) => $u['status'] === 'active')) ?></div>
            <div class="stat-label"><?= e(tStatus('active')) ?></div>
        </div>
        <div class="stat-icon">✅</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-value"><?= count($data['roles']) ?></div>
            <div class="stat-label"><?= e(t('auth_account_type')) ?></div>
        </div>
        <div class="stat-icon">🛡️</div>
    </div>
</div>

<form method="get" class="filter-bar">
    <div class="filter-group">
        <label class="form-label"><?= e(t('search')) ?></label>
        <input class="form-control" type="text" name="q" value="<?= e($data['search']) ?>" placeholder="<?= e(t('auth_full_name')) ?> / <?= e(t('auth_email')) ?>">
    </div>
    <div class="filter-group" style="max-width:220px;">
        <label class="form-label"><?= e(t('auth_account_type')) ?></label>
        <select class="form-control" name="role_id">
            <option value="0"><?= e(t('all')) ?></option>
            <?php foreach ($data['roles'] as $r): ?>
                <option value="<?= (int)$r['id'] ?>" <?= $data['roleFilter'] === (int)$r['id'] ? 'selected' : '' ?>><?= e(tRole($r['name'])) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary"><?= e(t('filter')) ?></button>
    <a href="<?= e(moduleUrl('Users', 'views/BackOffice/index.php')) ?>" class="btn btn-outline"><?= e(t('reset')) ?></a>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('auth_full_name')) ?></th>
                <th><?= e(t('auth_email')) ?></th>
                <th><?= e(t('auth_account_type')) ?></th>
                <th><?= e(t('status')) ?></th>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['users'] as $u): ?>
                <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><strong><?= e($u['full_name']) ?></strong></td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <form method="post" class="flex-gap" style="flex-wrap:nowrap;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="update_user">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <select class="form-control" name="role_id" style="width:auto;padding:6px 10px;">
                                <?php foreach ($data['roles'] as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>" <?= (int)$u['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e(tRole($r['name'])) ?></option>
                                <?php endforeach; ?>
                            </select>
                    </td>
                    <td>
                            <select class="form-control" name="status" style="width:auto;padding:6px 10px;">
                                <?php foreach (['active', 'inactive', 'suspended'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $u['status'] === $st ? 'selected' : '' ?>><?= e(tStatus($st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                    </td>
                    <td>
                        <div class="table-actions">
                            <button type="submit" class="btn btn-primary btn-sm"><?= e(t('save')) ?></button>
                        </form>
                        <?php if ((int)$u['id'] !== currentUserId()): ?>
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                            </form>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_footer.php'; ?>
