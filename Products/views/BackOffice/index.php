<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/ProductsController.php';

requireRole([ROLE_ADMIN]);
$controller = new ProductsController();
$controller->handleManageActions();
$data = $controller->getAdminData();

$pageTitle = t('products_admin_title');
$adminHeading = t('products_admin_title');
$adminSubheading = t('products_sub');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_sidebar.php';
?>
<div class="mb-2 flex-gap" style="justify-content:space-between;">
    <form method="get" class="flex-gap">
        <input class="form-control" style="width:260px;" type="text" name="q" value="<?= e($data['search']) ?>" placeholder="<?= e(t('products_search_placeholder')) ?>">
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('filter')) ?></button>
    </form>
    <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php')) ?>" class="btn btn-primary btn-sm">+ <?= e(t('products_new')) ?></a>
</div>

<div class="table-wrap mb-3">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('products_name')) ?></th>
                <th><?= e(t('products_producer')) ?></th>
                <th><?= e(t('category')) ?></th>
                <th><?= e(t('price')) ?></th>
                <th><?= e(t('products_season')) ?></th>
                <th><?= e(t('status')) ?></th>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['products'] as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td><strong><?= e($p['name']) ?></strong></td>
                    <td><?= e($p['business_name']) ?></td>
                    <td><?= e(tCategory($p['category'])) ?></td>
                    <td><?= e(formatPrice($p['price'])) ?></td>
                    <td><?= !empty($p['is_seasonal']) ? '🌿 ' . e(tSeason($p['season'])) : e(tSeason($p['season'])) ?></td>
                    <td><span class="badge <?= $p['availability_status'] === 'available' ? 'badge-green' : 'badge-amber' ?>"><?= e(tStatus($p['availability_status'])) ?></span></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php', ['edit' => (int)$p['id']])) ?>" class="btn btn-secondary btn-sm"><?= e(t('edit')) ?></a>
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="back" value="admin">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h3 class="mb-2"><?= e(t('products_producers_title')) ?></h3>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('auth_business_name')) ?></th>
                <th><?= e(t('auth_full_name')) ?></th>
                <th><?= e(t('auth_city')) ?></th>
                <th><?= e(t('nav_products')) ?></th>
                <th><?= e(t('status')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['producers'] as $pr): ?>
                <tr>
                    <td><?= (int)$pr['id'] ?></td>
                    <td><strong><?= e($pr['business_name']) ?></strong></td>
                    <td><?= e($pr['full_name']) ?></td>
                    <td><?= e($pr['city']) ?></td>
                    <td><?= (int)$pr['product_count'] ?></td>
                    <td><span class="badge badge-green"><?= e(tStatus($pr['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_footer.php'; ?>
