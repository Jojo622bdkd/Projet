<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/ProductsController.php';

$controller = new ProductsController();
$data = $controller->getCatalogData();
$pageTitle = $data['seasonalOnly'] ? t('products_seasonal_title') : t('products_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e($pageTitle) ?></h1>
                <p><?= e($data['seasonalOnly'] ? t('products_seasonal_sub') : t('products_sub')) ?></p>
            </div>
            <div class="flex-gap">
                <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/producers.php')) ?>" class="btn btn-outline">🧑‍🌾 <?= e(t('nav_producers')) ?></a>
                <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php', $data['seasonalOnly'] ? [] : ['seasonal' => 1])) ?>" class="btn <?= $data['seasonalOnly'] ? 'btn-secondary' : 'btn-outline' ?>">🌿 <?= e(t('nav_seasonal')) ?></a>
                <?php if (isProducer() || isAdmin()): ?>
                    <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/manage.php')) ?>" class="btn btn-primary">+ <?= e(t('nav_manage_products')) ?></a>
                <?php endif; ?>
            </div>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <form method="get" class="filter-bar">
            <div class="filter-group">
                <label class="form-label"><?= e(t('search')) ?></label>
                <input class="form-control" type="text" name="q" value="<?= e($data['search']) ?>" placeholder="<?= e(t('products_search_placeholder')) ?>">
            </div>
            <div class="filter-group" style="max-width:190px;">
                <label class="form-label"><?= e(t('category')) ?></label>
                <select class="form-control" name="category">
                    <option value=""><?= e(t('all')) ?></option>
                    <?php foreach (ProductModel::CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $data['category'] === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="max-width:180px;">
                <label class="form-label"><?= e(t('products_season')) ?></label>
                <select class="form-control" name="season">
                    <option value=""><?= e(t('all')) ?></option>
                    <?php foreach (ProductModel::SEASONS as $s): ?>
                        <option value="<?= e($s) ?>" <?= $data['season'] === $s ? 'selected' : '' ?>><?= e(tSeason($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label class="form-check" style="margin-bottom:10px;">
                <input type="checkbox" name="seasonal" value="1" <?= $data['seasonalOnly'] ? 'checked' : '' ?>>
                <span><?= e(t('products_only_seasonal')) ?></span>
            </label>
            <button type="submit" class="btn btn-primary"><?= e(t('filter')) ?></button>
            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline"><?= e(t('reset')) ?></a>
        </form>

        <?php if (empty($data['products'])): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🌾</div>
                <p><?= e(t('no_results')) ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($data['products'] as $p): ?>
                    <article class="card card-hover">
                        <div class="card-media">
                            <?php if ($img = productImageUrl($p)): ?>
                                <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                            <?php else: ?>
                                🌾
                            <?php endif; ?>
                            <span class="badge <?= !empty($p['is_seasonal']) ? 'badge-green' : 'badge-info' ?> card-media-badge">
                                <?= !empty($p['is_seasonal']) ? e(tSeason($p['season'])) : e(tCategory($p['category'])) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="flex-gap" style="justify-content:space-between;margin-bottom:6px;">
                                <span class="badge badge-muted"><?= e(tCategory($p['category'])) ?></span>
                                <span class="badge <?= $p['availability_status'] === 'available' ? 'badge-green' : ($p['availability_status'] === 'low_stock' ? 'badge-amber' : 'badge-red') ?>">
                                    <?= e(tStatus($p['availability_status'])) ?>
                                </span>
                            </div>
                            <h3 style="margin-bottom:6px;"><?= e($p['name']) ?></h3>
                            <p style="font-size:0.88rem;"><?= e(mb_strimwidth($p['description'] ?? '', 0, 100, '...')) ?></p>
                            <div class="meta-row">
                                <span>📍 <?= e($p['harvest_region'] ?: $p['producer_city']) ?></span>
                                <span>🧑‍🌾 <?= e($p['business_name']) ?></span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <span class="price-tag"><?= e(formatPrice($p['price'])) ?> <small class="text-muted">/ <?= e($p['unit']) ?></small></span>
                            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/detail.php', ['id' => (int)$p['id']])) ?>" class="btn btn-outline btn-sm"><?= e(t('details')) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
