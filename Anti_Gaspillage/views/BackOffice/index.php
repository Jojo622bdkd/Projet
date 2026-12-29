<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/WasteController.php';

requireRole([ROLE_ADMIN]);
$controller = new WasteController();
$controller->handleManageActions(true);
$data = $controller->getAdminData();

$pageTitle = t('waste_admin_title');
$adminHeading = t('waste_admin_title');
$adminSubheading = t('waste_sub');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_sidebar.php';
?>
<div class="mb-2">
    <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/manage.php')) ?>" class="btn btn-primary btn-sm">+ <?= e(t('waste_new_offer')) ?></a>
</div>

<div class="table-wrap mb-3">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('waste_title')) ?></th>
                <th><?= e(t('waste_store_name')) ?></th>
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
                    <td><?= (int)$o['id'] ?></td>
                    <td><strong><?= e($o['title']) ?></strong></td>
                    <td><?= e($o['store_name']) ?></td>
                    <td><?= e($o['city']) ?></td>
                    <td><?= e(formatPrice($o['discounted_price'])) ?></td>
                    <td><?= (int)$o['quantity_available'] ?></td>
                    <td><span class="badge <?= $o['status'] === 'available' ? 'badge-green' : 'badge-amber' ?>"><?= e(tStatus($o['status'])) ?></span></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/manage.php', ['edit' => (int)$o['id']])) ?>" class="btn btn-secondary btn-sm"><?= e(t('edit')) ?></a>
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
                <th>#</th>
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
                    <td><?= (int)$r['id'] ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= e($r['customer_name']) ?></td>
                    <td><?= (int)$r['quantity'] ?></td>
                    <td><span class="badge <?= $r['reservation_status'] === 'cancelled' ? 'badge-red' : 'badge-green' ?>"><?= e(tStatus($r['reservation_status'])) ?></span></td>
                    <td>
                        <?php if (in_array($r['reservation_status'], ['pending', 'confirmed'], true)): ?>
                            <div class="table-actions">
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
                            </div>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_footer.php'; ?>
