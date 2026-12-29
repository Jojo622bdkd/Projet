<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/WasteController.php';

requireLogin();
$controller = new WasteController();
$controller->handleReservationAction(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/reservations.php'));
$reservations = $controller->getUserReservations();
$pageTitle = t('waste_reservations_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('waste_reservations_title')) ?></h1>
                <p><?= e(t('waste_reservations_sub')) ?></p>
            </div>
            <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline">← <?= e(t('nav_anti_waste')) ?></a>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <?php if (empty($reservations)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🧺</div>
                <p><?= e(t('no_results')) ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= e(t('waste_title')) ?></th>
                            <th><?= e(t('waste_store_name')) ?></th>
                            <th><?= e(t('quantity')) ?></th>
                            <th><?= e(t('total')) ?></th>
                            <th><?= e(t('waste_pickup_date')) ?></th>
                            <th><?= e(t('status')) ?></th>
                            <th><?= e(t('actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $r): ?>
                            <tr>
                                <td><strong><?= e($r['title']) ?></strong></td>
                                <td><?= e($r['store_name']) ?> · <?= e($r['city']) ?></td>
                                <td><?= (int)$r['quantity'] ?></td>
                                <td><?= e(formatPrice((float)$r['discounted_price'] * (int)$r['quantity'])) ?></td>
                                <td><?= e($r['pickup_date']) ?> (<?= e(substr($r['pickup_time_start'], 0, 5)) ?>-<?= e(substr($r['pickup_time_end'], 0, 5)) ?>)</td>
                                <td>
                                    <span class="badge <?= $r['reservation_status'] === 'confirmed' || $r['reservation_status'] === 'picked_up' ? 'badge-green' : ($r['reservation_status'] === 'cancelled' ? 'badge-red' : 'badge-amber') ?>">
                                        <?= e(tStatus($r['reservation_status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (in_array($r['reservation_status'], ['pending', 'confirmed'], true)): ?>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="cancel_reservation">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('waste_cancel_reservation')) ?></button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
