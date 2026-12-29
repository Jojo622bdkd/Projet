<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/ProductsController.php';

requireRole([ROLE_PRODUCER, ROLE_ADMIN]);
$controller = new ProductsController();
$controller->handleManageActions();
$data = $controller->getManageData();
$producer = $data['producer'];
$editing = $data['editing'];
$pageTitle = t('nav_manage_products');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('nav_manage_products')) ?></h1>
                <p><?= e($producer['business_name']) ?> — <?= e($producer['city']) ?></p>
            </div>
            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline">← <?= e(t('nav_products')) ?></a>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="grid grid-2 mb-3">
            <div class="form-card">
                <h3 class="mb-2"><?= e(t('products_producer_profile')) ?></h3>
                <form method="post" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_producer">
                    <div class="form-group">
                        <label class="form-label"><?= e(t('auth_business_name')) ?></label>
                        <input class="form-control" type="text" name="business_name" required value="<?= e($producer['business_name']) ?>">
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label"><?= e(t('auth_city')) ?></label>
                            <input class="form-control" type="text" name="city" required value="<?= e($producer['city']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('auth_phone')) ?></label>
                            <input class="form-control" type="text" name="phone" value="<?= e($producer['phone'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('auth_address')) ?></label>
                        <input class="form-control" type="text" name="address" value="<?= e($producer['address'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('products_description')) ?></label>
                        <textarea class="form-control" name="description"><?= e($producer['description'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary"><?= e(t('save')) ?></button>
                </form>
            </div>

            <div class="form-card">
                <h3 class="mb-2"><?= e($editing ? t('products_edit') : t('products_new')) ?></h3>
                <form method="post" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_product">
                    <input type="hidden" name="product_id" value="<?= (int)($editing['id'] ?? 0) ?>">

                    <div class="form-grid">
                        <div class="form-group full">
                            <label class="form-label"><?= e(t('products_name')) ?></label>
                            <input class="form-control" type="text" name="name" required value="<?= e($editing['name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('category')) ?></label>
                            <select class="form-control" name="category">
                                <?php foreach (ProductModel::CATEGORIES as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= ($editing['category'] ?? 'oils') === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('products_availability')) ?></label>
                            <select class="form-control" name="availability_status">
                                <?php foreach (ProductModel::STATUSES as $st): ?>
                                    <option value="<?= e($st) ?>" <?= ($editing['availability_status'] ?? 'available') === $st ? 'selected' : '' ?>><?= e(tStatus($st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('price')) ?> (<?= e(t('currency_dt')) ?>)</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="price" required value="<?= e((string)($editing['price'] ?? '10.00')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('quantity')) ?> / <?= e(t('unit')) ?></label>
                            <div class="flex-gap" style="flex-wrap:nowrap;">
                                <input class="form-control" type="number" step="0.01" min="0" name="quantity" required value="<?= e((string)($editing['quantity'] ?? '10')) ?>">
                                <input class="form-control" type="text" name="unit" value="<?= e($editing['unit'] ?? 'kg') ?>" style="max-width:90px;">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('products_season')) ?></label>
                            <select class="form-control" name="season">
                                <?php foreach (ProductModel::SEASONS as $s): ?>
                                    <option value="<?= e($s) ?>" <?= ($editing['season'] ?? 'all_year') === $s ? 'selected' : '' ?>><?= e(tSeason($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('products_harvest_region')) ?></label>
                            <input class="form-control" type="text" name="harvest_region" value="<?= e($editing['harvest_region'] ?? $producer['city']) ?>">
                        </div>
                        <div class="form-group full">
                            <label class="form-check">
                                <input type="checkbox" name="is_seasonal" value="1" <?= !empty($editing['is_seasonal']) ? 'checked' : '' ?>>
                                <span><?= e(t('products_is_seasonal')) ?></span>
                            </label>
                        </div>
                        <div class="form-group full">
                            <label class="form-label"><?= e(t('products_description')) ?></label>
                            <textarea class="form-control" name="description"><?= e($editing['description'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group full">
                            <label class="form-label"><?= e(t('image')) ?></label>
                            <input class="form-control" type="file" name="image" accept="image/*">
                        </div>
                    </div>
                    <div class="flex-gap">
                        <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
                        <?php if ($editing): ?>
                            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php')) ?>" class="btn btn-outline"><?= e(t('cancel')) ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= e(t('products_name')) ?></th>
                        <th><?= e(t('category')) ?></th>
                        <th><?= e(t('price')) ?></th>
                        <th><?= e(t('quantity')) ?></th>
                        <th><?= e(t('products_season')) ?></th>
                        <th><?= e(t('status')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['products'] as $p): ?>
                        <tr>
                            <td><strong><?= e($p['name']) ?></strong></td>
                            <td><?= e(tCategory($p['category'])) ?></td>
                            <td><?= e(formatPrice($p['price'])) ?></td>
                            <td><?= rtrim(rtrim((string)$p['quantity'], '0'), '.') ?> <?= e($p['unit']) ?></td>
                            <td><?= !empty($p['is_seasonal']) ? '🌿 ' . e(tSeason($p['season'])) : e(tSeason($p['season'])) ?></td>
                            <td><span class="badge <?= $p['availability_status'] === 'available' ? 'badge-green' : 'badge-amber' ?>"><?= e(tStatus($p['availability_status'])) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php', ['edit' => (int)$p['id']])) ?>" class="btn btn-outline btn-sm"><?= e(t('edit')) ?></a>
                                    <form method="post">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_product">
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
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
