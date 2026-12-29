<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/WasteController.php';

requireRole([ROLE_PRODUCER, ROLE_ADMIN]);
$controller = new WasteController();
$controller->handleManageActions(false);
$data = $controller->getManageData();
$editing = $data['editing'];
$pageTitle = t('nav_manage_offers');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <h1><?= e(t('nav_manage_offers')) ?></h1>
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline">← <?= e(t('nav_anti_waste')) ?></a>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="form-card mb-3">
            <h3 class="mb-2"><?= e($editing ? t('waste_edit_offer') : t('waste_new_offer')) ?></h3>
            <form method="post" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save_offer">
                <input type="hidden" name="offer_id" value="<?= (int)($editing['id'] ?? 0) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_title')) ?></label>
                        <input class="form-control" type="text" name="title" required value="<?= e($editing['title'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_store_name')) ?></label>
                        <input class="form-control" type="text" name="store_name" required value="<?= e($editing['store_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('auth_address')) ?></label>
                        <input class="form-control" type="text" name="address" required value="<?= e($editing['address'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_city')) ?></label>
                        <input class="form-control" type="text" name="city" required value="<?= e($editing['city'] ?? 'Tunis') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('category')) ?></label>
                        <select class="form-control" name="category">
                            <?php foreach (WasteModel::CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= ($editing['category'] ?? 'vegetables') === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('status')) ?></label>
                        <select class="form-control" name="status">
                            <?php foreach (WasteModel::OFFER_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= ($editing['status'] ?? 'available') === $st ? 'selected' : '' ?>><?= e(tStatus($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_original_price')) ?> (<?= e(t('currency_dt')) ?>)</label>
                        <input class="form-control" type="number" step="0.01" min="0" name="original_price" required value="<?= e((string)($editing['original_price'] ?? '15.00')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_discounted_price')) ?> (<?= e(t('currency_dt')) ?>)</label>
                        <input class="form-control" type="number" step="0.01" min="0" name="discounted_price" required value="<?= e((string)($editing['discounted_price'] ?? '5.00')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_qty_available')) ?></label>
                        <input class="form-control" type="number" min="0" name="quantity_available" required value="<?= (int)($editing['quantity_available'] ?? 5) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_pickup_date')) ?></label>
                        <input class="form-control" type="date" name="pickup_date" required value="<?= e($editing['pickup_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_pickup_start')) ?></label>
                        <input class="form-control" type="time" name="pickup_time_start" required value="<?= e(substr($editing['pickup_time_start'] ?? '17:00', 0, 5)) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('waste_pickup_end')) ?></label>
                        <input class="form-control" type="time" name="pickup_time_end" required value="<?= e(substr($editing['pickup_time_end'] ?? '19:30', 0, 5)) ?>">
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
                        <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/manage.php')) ?>" class="btn btn-outline"><?= e(t('cancel')) ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-wrap mb-3">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= e(t('waste_title')) ?></th>
                        <th><?= e(t('waste_city')) ?></th>
                        <th><?= e(t('price')) ?></th>
                        <th><?= e(t('waste_qty_available')) ?></th>
                        <th><?= e(t('status')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['offers'] as $o): ?>
                        <tr>
                            <td><strong><?= e($o['title']) ?></strong></td>
                            <td><?= e($o['city']) ?></td>
                            <td><?= e(formatPrice($o['discounted_price'])) ?> <small class="price-old"><?= e(formatPrice($o['original_price'])) ?></small></td>
                            <td><?= (int)$o['quantity_available'] ?></td>
                            <td><span class="badge <?= $o['status'] === 'available' ? 'badge-green' : 'badge-amber' ?>"><?= e(tStatus($o['status'])) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/manage.php', ['edit' => (int)$o['id']])) ?>" class="btn btn-outline btn-sm"><?= e(t('edit')) ?></a>
                                    <form method="post">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_offer">
                                        <input type="hidden" name="offer_id" value="<?= (int)$o['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3 class="mb-2"><?= e(t('waste_merchant_reservations')) ?></h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= e(t('waste_title')) ?></th>
                        <th><?= e(t('auth_full_name')) ?></th>
                        <th><?= e(t('quantity')) ?></th>
                        <th><?= e(t('status')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['reservations'] as $r): ?>
                        <tr>
                            <td><?= e($r['title']) ?></td>
                            <td><?= e($r['customer_name']) ?></td>
                            <td><?= (int)$r['quantity'] ?></td>
                            <td><span class="badge <?= $r['reservation_status'] === 'cancelled' ? 'badge-red' : 'badge-green' ?>"><?= e(tStatus($r['reservation_status'])) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <?php if (in_array($r['reservation_status'], ['pending', 'confirmed'], true)): ?>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="pickup_reservation">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('waste_mark_picked_up')) ?></button>
                                        </form>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="cancel_reservation">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= e(t('waste_cancel_reservation')) ?></button>
                                        </form>
                                    <?php endif; ?>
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
