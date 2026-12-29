<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/ProductsController.php';

$controller = new ProductsController();
$producers = $controller->getProducers(true);
$pageTitle = t('products_producers_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('products_producers_title')) ?></h1>
                <p><?= e(t('products_producers_sub')) ?></p>
            </div>
            <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline">← <?= e(t('nav_products')) ?></a>
        </div>

        <div class="grid grid-2">
            <?php foreach ($producers as $pr): ?>
                <div class="card card-hover">
                    <div class="card-body">
                        <div class="flex-gap" style="justify-content:space-between;">
                            <h3>🧑‍🌾 <?= e($pr['business_name']) ?></h3>
                            <span class="badge badge-green"><?= (int)$pr['product_count'] ?> <?= e(t('nav_products')) ?></span>
                        </div>
                        <p class="mt-1"><?= e($pr['description'] ?? '') ?></p>
                        <div class="meta-row">
                            <span>📍 <?= e($pr['city']) ?><?= !empty($pr['address']) ? ', ' . e($pr['address']) : '' ?></span>
                            <?php if (!empty($pr['phone'])): ?>
                                <span>📞 <?= e($pr['phone']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <span class="text-muted" style="font-size:0.84rem;"><?= e($pr['full_name']) ?></span>
                        <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php', ['producer_id' => (int)$pr['id']])) ?>" class="btn btn-primary btn-sm">
                            <?= e(t('products_view_all_by_producer')) ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
