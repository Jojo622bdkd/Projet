<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/InventoryController.php';

requireLogin();
$controller = new InventoryController();
$controller->handleActions(false);
$data = $controller->getFrontData();
$editing = $data['editing'];
$stats = $data['stats'];
$pageTitle = t('inventory_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('inventory_title')) ?></h1>
                <p><?= e(t('inventory_sub')) ?></p>
            </div>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="generate_ideas">
                <button type="submit" class="btn btn-secondary">✨ <?= e(t('inventory_generate_ideas')) ?></button>
            </form>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="grid grid-3 mb-3">
            <div class="stat-card">
                <div>
                    <div class="stat-value"><?= $stats['total'] ?></div>
                    <div class="stat-label"><?= e(t('inventory_stat_total')) ?></div>
                </div>
                <div class="stat-icon">🥫</div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-value" style="color:var(--amber);"><?= $stats['soon'] ?></div>
                    <div class="stat-label"><?= e(t('inventory_stat_soon')) ?></div>
                </div>
                <div class="stat-icon" style="background:var(--amber-light);">⏳</div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-value" style="color:var(--danger);"><?= $stats['expired'] ?></div>
                    <div class="stat-label"><?= e(t('inventory_stat_expired')) ?></div>
                </div>
                <div class="stat-icon" style="background:var(--danger-light);">⚠️</div>
            </div>
        </div>

        <div class="form-card mb-3">
            <h3 class="mb-2"><?= e($editing ? t('inventory_edit_item') : t('inventory_add_item')) ?></h3>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save_item">
                <input type="hidden" name="item_id" value="<?= (int)($editing['id'] ?? 0) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label"><?= e(t('inventory_name')) ?></label>
                        <input class="form-control" type="text" name="name" required value="<?= e($editing['name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('category')) ?></label>
                        <select class="form-control" name="category">
                            <?php foreach (InventoryModel::CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= ($editing['category'] ?? 'vegetables') === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('quantity')) ?> / <?= e(t('unit')) ?></label>
                        <div class="flex-gap" style="flex-wrap:nowrap;">
                            <input class="form-control" type="number" step="0.01" min="0.01" name="quantity" required value="<?= e((string)($editing['quantity'] ?? '1')) ?>">
                            <input class="form-control" type="text" name="unit" value="<?= e($editing['unit'] ?? 'pcs') ?>" style="max-width:100px;">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('inventory_expiration')) ?></label>
                        <input class="form-control" type="date" name="expiration_date" value="<?= e($editing['expiration_date'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('inventory_purchase')) ?></label>
                        <input class="form-control" type="date" name="purchase_date" value="<?= e($editing['purchase_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('notes')) ?></label>
                        <input class="form-control" type="text" name="notes" value="<?= e($editing['notes'] ?? '') ?>">
                    </div>
                </div>
                <div class="flex-gap">
                    <button type="submit" class="btn btn-primary"><?= e(t('save')) ?></button>
                    <?php if ($editing): ?>
                        <a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline"><?= e(t('cancel')) ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="flex-gap mb-2">
            <a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php', ['filter' => 'all'])) ?>" class="btn btn-sm <?= $data['filter'] === 'all' ? 'btn-primary' : 'btn-outline' ?>"><?= e(t('all')) ?></a>
            <a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php', ['filter' => 'soon'])) ?>" class="btn btn-sm <?= $data['filter'] === 'soon' ? 'btn-primary' : 'btn-outline' ?>">⏳ <?= e(t('inventory_expiring_soon')) ?></a>
            <a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php', ['filter' => 'expired'])) ?>" class="btn btn-sm <?= $data['filter'] === 'expired' ? 'btn-primary' : 'btn-outline' ?>">⚠️ <?= e(t('inventory_expired')) ?></a>
        </div>

        <?php if (empty($data['items'])): ?>
            <div class="empty-state mb-3">
                <div class="empty-state-icon">🥫</div>
                <p><?= e(t('no_results')) ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap mb-3">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= e(t('inventory_name')) ?></th>
                            <th><?= e(t('category')) ?></th>
                            <th><?= e(t('quantity')) ?></th>
                            <th><?= e(t('inventory_expiration')) ?></th>
                            <th><?= e(t('inventory_exp_status')) ?></th>
                            <th><?= e(t('actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['items'] as $item):
                            $st = InventoryModel::expiryStatus($item['expiration_date']);
                            $badgeClass = match ($st) {
                                'expired' => 'badge-red',
                                'soon'    => 'badge-amber',
                                'fresh'   => 'badge-green',
                                default   => 'badge-muted',
                            };
                            $label = match ($st) {
                                'expired' => t('inventory_expired'),
                                'soon'    => t('inventory_expiring_soon'),
                                'fresh'   => t('inventory_fresh'),
                                default   => t('inventory_no_expiry'),
                            };
                        ?>
                            <tr>
                                <td>
                                    <strong><?= e($item['name']) ?></strong>
                                    <?php if (!empty($item['notes'])): ?>
                                        <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($item['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(tCategory($item['category'])) ?></td>
                                <td><?= rtrim(rtrim((string)$item['quantity'], '0'), '.') ?> <?= e($item['unit']) ?></td>
                                <td><?= e($item['expiration_date'] ?: '—') ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($label) ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php', ['edit' => (int)$item['id']])) ?>" class="btn btn-outline btn-sm"><?= e(t('edit')) ?></a>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="section-title">
            <div>
                <h2>💡 <?= e(t('inventory_ideas_title')) ?></h2>
                <p><?= e(t('inventory_ideas_sub')) ?></p>
            </div>
        </div>

        <?php if (empty($data['ideas'])): ?>
            <div class="empty-state">
                <p><?= e(t('no_results')) ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($data['ideas'] as $idea): ?>
                    <div class="card card-hover">
                        <div class="card-body">
                            <span class="badge badge-green mb-1"><?= e($idea['item_name']) ?></span>
                            <h3><?= e($idea['recipe_title']) ?></h3>
                            <p style="font-size:0.86rem;" class="mt-1"><?= e($idea['suggestion_reason']) ?></p>
                        </div>
                        <div class="card-footer">
                            <span class="text-muted" style="font-size:0.82rem;">⏱ <?= (int)$idea['preparation_time'] + (int)$idea['cooking_time'] ?> <?= e(t('minutes_short')) ?></span>
                            <span class="badge badge-muted"><?= e(tCategory($idea['recipe_category'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
