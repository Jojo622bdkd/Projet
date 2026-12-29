<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/WasteController.php';

$controller = new WasteController();
$data = $controller->getCatalogData();
$pageTitle = t('waste_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('waste_title')) ?></h1>
                <p><?= e(t('waste_sub')) ?></p>
            </div>
            <div class="flex-gap">
                <?php if (isLoggedIn()): ?>
                    <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/reservations.php')) ?>" class="btn btn-outline">🧺 <?= e(t('nav_reservations')) ?></a>
                <?php endif; ?>
                <?php if (isProducer() || isAdmin()): ?>
                    <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/manage.php')) ?>" class="btn btn-primary">+ <?= e(t('nav_manage_offers')) ?></a>
                <?php endif; ?>
            </div>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <form method="get" class="filter-bar">
            <div class="filter-group">
                <label class="form-label"><?= e(t('search')) ?></label>
                <input class="form-control" type="text" name="q" value="<?= e($data['search']) ?>" placeholder="<?= e(t('waste_store_name')) ?>...">
            </div>
            <div class="filter-group" style="max-width:180px;">
                <label class="form-label"><?= e(t('waste_city')) ?></label>
                <select class="form-control" name="city">
                    <option value=""><?= e(t('all')) ?></option>
                    <?php foreach ($data['cities'] as $c): ?>
                        <option value="<?= e($c) ?>" <?= $data['city'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="max-width:180px;">
                <label class="form-label"><?= e(t('category')) ?></label>
                <select class="form-control" name="category">
                    <option value=""><?= e(t('all')) ?></option>
                    <?php foreach (WasteModel::CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $data['category'] === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(t('filter')) ?></button>
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline"><?= e(t('reset')) ?></a>
        </form>

        <?php if (empty($data['offers'])): ?>
            <div class="empty-state">
                <div class="empty-state-icon">♻️</div>
                <p><?= e(t('no_results')) ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($data['offers'] as $o):
                    $disc = WasteModel::discountPercent($o['original_price'], $o['discounted_price']);
                ?>
                    <article class="card card-hover">
                        <div class="card-media">
                            <?php if ($img = mediaUrl($o['image'])): ?>
                                <img src="<?= e($img) ?>" alt="<?= e($o['title']) ?>">
                            <?php else: ?>
                                ♻️
                            <?php endif; ?>
                            <?php if ($disc > 0): ?>
                                <span class="badge badge-red card-media-badge">-<?= $disc ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="flex-gap" style="justify-content:space-between;margin-bottom:6px;">
                                <span class="badge badge-muted"><?= e(tCategory($o['category'])) ?></span>
                                <span class="badge badge-green"><?= (int)$o['quantity_available'] ?> <?= e(t('status_available')) ?></span>
                            </div>
                            <h3><?= e($o['title']) ?></h3>
                            <p style="font-size:0.88rem;" class="mt-1"><?= e($o['store_name']) ?> · <?= e($o['city']) ?></p>
                            <div class="meta-row">
                                <span>🗓 <?= e($o['pickup_date']) ?></span>
                                <span>🕒 <?= e(substr($o['pickup_time_start'], 0, 5)) ?> - <?= e(substr($o['pickup_time_end'], 0, 5)) ?></span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div>
                                <span class="price-tag"><?= e(formatPrice($o['discounted_price'])) ?></span>
                                <span class="price-old"><?= e(formatPrice($o['original_price'])) ?></span>
                            </div>
                            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/detail.php', ['id' => (int)$o['id']])) ?>" class="btn btn-primary btn-sm"><?= e(t('waste_reserve')) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
