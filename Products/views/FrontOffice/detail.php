<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/ProductsController.php';

$controller = new ProductsController();
$id = inputInt($_GET, 'id');
$product = $id > 0 ? $controller->getDetail($id) : null;
if (!$product) {
    setFlash('error', t('products_not_found'));
    redirect(moduleUrl('Products', 'views/FrontOffice/index.php'));
}
$pageTitle = $product['name'];

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_products')) ?></a>
            <span>/</span>
            <span><?= e($product['name']) ?></span>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <div class="card-media" style="height:360px;">
                    <?php if ($img = mediaUrl($product['image'])): ?>
                        <img src="<?= e($img) ?>" alt="<?= e($product['name']) ?>">
                    <?php else: ?>
                        <span style="font-size:5rem;">🌾</span>
                    <?php endif; ?>
                    <?php if (!empty($product['is_seasonal'])): ?>
                        <span class="badge badge-green card-media-badge">🌿 <?= e(t('products_is_seasonal')) ?>: <?= e(tSeason($product['season'])) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="flex-gap mb-1">
                        <span class="badge badge-muted"><?= e(tCategory($product['category'])) ?></span>
                        <span class="badge <?= $product['availability_status'] === 'available' ? 'badge-green' : ($product['availability_status'] === 'low_stock' ? 'badge-amber' : 'badge-red') ?>">
                            <?= e(tStatus($product['availability_status'])) ?>
                        </span>
                    </div>
                    <h1 style="font-size:2rem;"><?= e($product['name']) ?></h1>
                    <p class="price-tag mt-1" style="font-size:1.6rem;">
                        <?= e(formatPrice($product['price'])) ?> <small class="text-muted" style="font-size:0.9rem;">/ <?= e($product['unit']) ?></small>
                    </p>
                    <p class="mt-2"><?= e($product['description'] ?? '') ?></p>

                    <div class="meta-row mt-2">
                        <span>📦 <?= e(t('quantity')) ?>: <strong><?= rtrim(rtrim((string)$product['quantity'], '0'), '.') ?> <?= e($product['unit']) ?></strong></span>
                        <span>📍 <?= e(t('products_harvest_region')) ?>: <strong><?= e($product['harvest_region'] ?: $product['producer_city']) ?></strong></span>
                        <span>🗓 <?= e(t('products_season')) ?>: <strong><?= e(tSeason($product['season'])) ?></strong></span>
                    </div>

                    <div style="margin-top:24px;padding:18px;border-radius:12px;background:var(--surface-soft);border:1px solid var(--border);">
                        <h4 class="mb-1">🧑‍🌾 <?= e($product['business_name']) ?></h4>
                        <p style="font-size:0.88rem;"><?= e($product['producer_desc'] ?? '') ?></p>
                        <div class="meta-row">
                            <span>📍 <?= e($product['producer_city']) ?></span>
                            <?php if (!empty($product['producer_phone'])): ?>
                                <span>📞 <?= e($product['producer_phone']) ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php', ['producer_id' => (int)$product['producer_id']])) ?>" class="btn btn-outline btn-sm mt-1">
                            <?= e(t('products_view_all_by_producer')) ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
