<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/InventoryController.php';

requireRole([ROLE_ADMIN]);
$controller = new InventoryController();
$controller->handleActions(true);
$data = $controller->getAdminData();

$pageTitle = t('inventory_admin_title');
$adminHeading = t('inventory_admin_title');
$adminSubheading = t('inventory_sub');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_sidebar.php';
?>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('inventory_name')) ?></th>
                <th><?= e(t('auth_full_name')) ?></th>
                <th><?= e(t('quantity')) ?></th>
                <th><?= e(t('inventory_expiration')) ?></th>
                <th><?= e(t('inventory_exp_status')) ?></th>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['items'] as $item):
                $st = InventoryModel::expiryStatus($item['expiration_date']);
                $badgeClass = $st === 'expired' ? 'badge-red' : ($st === 'soon' ? 'badge-amber' : ($st === 'fresh' ? 'badge-green' : 'badge-muted'));
                $label = $st === 'expired' ? t('inventory_expired') : ($st === 'soon' ? t('inventory_expiring_soon') : ($st === 'fresh' ? t('inventory_fresh') : t('inventory_no_expiry')));
            ?>
                <tr>
                    <td><?= (int)$item['id'] ?></td>
                    <td><strong><?= e($item['name']) ?></strong></td>
                    <td><?= e($item['owner_name']) ?></td>
                    <td><?= rtrim(rtrim((string)$item['quantity'], '0'), '.') ?> <?= e($item['unit']) ?></td>
                    <td><?= e($item['expiration_date'] ?: '—') ?></td>
                    <td><span class="badge <?= $badgeClass ?>"><?= e($label) ?></span></td>
                    <td>
                        <form method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_item">
                            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_footer.php'; ?>
