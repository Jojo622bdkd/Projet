<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/WasteController.php';

$controller = new WasteController();
$id = inputInt($_GET, 'id');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->handleReserve($id);
}

$offer = $id > 0 ? $controller->getDetail($id) : null;
if (!$offer) {
    setFlash('error', t('no_results'));
    redirect(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php'));
}

$disc = WasteModel::discountPercent($offer['original_price'], $offer['discounted_price']);
$pageTitle = $offer['title'];

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_anti_waste')) ?></a>
            <span>/</span>
            <span><?= e($offer['title']) ?></span>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="grid grid-2">
            <div class="card">
                <div class="card-media" style="height:340px;">
                    <?php if ($img = mediaUrl($offer['image'])): ?>
                        <img src="<?= e($img) ?>" alt="<?= e($offer['title']) ?>">
                    <?php else: ?>
                        <span style="font-size:5rem;">♻️</span>
                    <?php endif; ?>
                    <?php if ($disc > 0): ?>
                        <span class="badge badge-red card-media-badge" style="font-size:0.95rem;">-<?= $disc ?>%</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="flex-gap mb-1">
                        <span class="badge badge-muted"><?= e(tCategory($offer['category'])) ?></span>
                        <span class="badge <?= $offer['status'] === 'available' && (int)$offer['quantity_available'] > 0 ? 'badge-green' : 'badge-red' ?>">
                            <?= e(tStatus($offer['status'])) ?> (<?= (int)$offer['quantity_available'] ?>)
                        </span>
                    </div>
                    <h1 style="font-size:1.95rem;"><?= e($offer['title']) ?></h1>
                    <p class="mt-1"><?= e($offer['description'] ?? '') ?></p>

                    <div class="mt-2 mb-2">
                        <span class="price-tag" style="font-size:1.7rem;"><?= e(formatPrice($offer['discounted_price'])) ?></span>
                        <span class="price-old" style="font-size:1.1rem;"><?= e(formatPrice($offer['original_price'])) ?></span>
                    </div>

                    <div style="background:var(--surface-soft);border:1px solid var(--border);border-radius:12px;padding:16px;margin-bottom:20px;">
                        <div><strong>🏪 <?= e($offer['store_name']) ?></strong></div>
                        <div class="meta-row" style="margin-bottom:4px;">
                            <span>📍 <?= e($offer['address']) ?>, <?= e($offer['city']) ?></span>
                        </div>
                        <div class="meta-row" style="margin-bottom:0;">
                            <span>🗓 <?= e(t('waste_pickup_date')) ?>: <strong><?= e($offer['pickup_date']) ?></strong></span>
                            <span>🕒 <?= e(substr($offer['pickup_time_start'], 0, 5)) ?> - <?= e(substr($offer['pickup_time_end'], 0, 5)) ?></span>
                        </div>
                    </div>

                    <?php if ($offer['status'] === 'available' && (int)$offer['quantity_available'] > 0): ?>
                        <?php if (isLoggedIn()): ?>
                            <form method="post" class="flex-gap">
                                <?= csrfField() ?>
                                <div style="max-width:130px;">
                                    <label class="form-label" for="qty"><?= e(t('quantity')) ?></label>
                                    <input class="form-control" type="number" id="qty" name="quantity" min="1" max="<?= (int)$offer['quantity_available'] ?>" value="1" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg" style="margin-top:22px;">🧺 <?= e(t('waste_reserve')) ?></button>
                            </form>
                        <?php else: ?>
                            <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/login.php', ($vn = validateRedirectTarget($_SERVER['REQUEST_URI'] ?? null)) ? ['next' => $vn] : [])) ?>" class="btn btn-primary btn-lg">
                                <?= e(t('waste_login_to_reserve')) ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
