<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/MealPlannerController.php';

requireLogin();
$controller = new MealPlannerController();
$controller->handleActions(false);
$data = $controller->getFrontData();
$activePlan = $data['activePlan'];
$pageTitle = t('planner_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('planner_title')) ?></h1>
                <p><?= e(t('planner_sub')) ?></p>
            </div>
            <?php if ($activePlan): ?>
                <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/shopping.php', ['plan' => (int)$activePlan['id']])) ?>" class="btn btn-secondary">🛒 <?= e(t('nav_shopping_list')) ?></a>
            <?php endif; ?>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="grid grid-2 mb-3">
            <div class="form-card">
                <h3 class="mb-2"><?= e(t('planner_new')) ?></h3>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_plan">
                    <div class="form-group">
                        <label class="form-label"><?= e(t('planner_plan_title')) ?></label>
                        <input class="form-control" type="text" name="title" required placeholder="<?= e(t('planner_plan_title')) ?>">
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label"><?= e(t('planner_start_date')) ?></label>
                            <input class="form-control" type="date" name="start_date" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('planner_end_date')) ?></label>
                            <input class="form-control" type="date" name="end_date" required value="<?= date('Y-m-d', strtotime('+6 days')) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('planner_budget')) ?> (<?= e(t('currency_dt')) ?>)</label>
                        <input class="form-control" type="number" step="0.01" min="0" name="weekly_budget" value="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= e(t('notes')) ?></label>
                        <input class="form-control" type="text" name="notes">
                    </div>
                    <button type="submit" class="btn btn-primary"><?= e(t('create')) ?></button>
                </form>
            </div>

            <div class="form-card">
                <h3 class="mb-2"><?= e(t('planner_add_meal')) ?></h3>
                <?php if (!$activePlan): ?>
                    <p class="text-muted"><?= e(t('planner_new')) ?></p>
                <?php else: ?>
                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="add_meal">
                        <input type="hidden" name="meal_plan_id" value="<?= (int)$activePlan['id'] ?>">
                        <div class="form-group">
                            <label class="form-label"><?= e(t('planner_recipe')) ?></label>
                            <select class="form-control" name="recipe_id" required>
                                <?php foreach ($data['recipes'] as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"><?= e($r['title']) ?> (<?= e(tCategory($r['category'])) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"><?= e(t('planner_meal_date')) ?></label>
                                <input class="form-control" type="date" name="meal_date" required value="<?= e($activePlan['start_date']) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label"><?= e(t('planner_meal_type')) ?></label>
                                <select class="form-control" name="meal_type">
                                    <?php foreach (MealPlanModel::MEAL_TYPES as $mt): ?>
                                        <option value="<?= e($mt) ?>"><?= e(tMealType($mt)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= e(t('servings')) ?></label>
                            <input class="form-control" type="number" min="1" name="servings" value="2">
                        </div>
                        <button type="submit" class="btn btn-secondary">+ <?= e(t('planner_add_meal')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($data['plans'])): ?>
            <div class="flex-gap mb-2">
                <?php foreach ($data['plans'] as $p): ?>
                    <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => (int)$p['id']])) ?>"
                       class="btn btn-sm <?= $activePlan && (int)$activePlan['id'] === (int)$p['id'] ? 'btn-primary' : 'btn-outline' ?>">
                        📅 <?= e($p['title']) ?> (<?= (int)$p['meal_count'] ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($activePlan): ?>
            <div class="card mb-3">
                <div class="card-body flex-gap" style="justify-content:space-between;">
                    <div>
                        <h2><?= e($activePlan['title']) ?></h2>
                        <div class="meta-row">
                            <span>🗓 <?= e($activePlan['start_date']) ?> → <?= e($activePlan['end_date']) ?></span>
                            <span>💰 <?= e(t('planner_estimated_cost')) ?>: <strong><?= e(formatPrice($activePlan['weekly_budget'])) ?></strong></span>
                        </div>
                        <?php if (!empty($activePlan['notes'])): ?>
                            <p style="font-size:0.88rem;"><?= e($activePlan['notes']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="flex-gap">
                        <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/shopping.php', ['plan' => (int)$activePlan['id']])) ?>" class="btn btn-fresh btn-sm">🛒 <?= e(t('nav_shopping_list')) ?></a>
                        <form method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_plan">
                            <input type="hidden" name="plan_id" value="<?= (int)$activePlan['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                        </form>
                    </div>
                </div>
            </div>

            <?php if (empty($data['grouped'])): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📅</div>
                    <p><?= e(t('planner_shopping_empty')) ?></p>
                </div>
            <?php else: ?>
                <div class="grid grid-2">
                    <?php foreach ($data['grouped'] as $date => $meals): ?>
                        <div class="card">
                            <div class="card-body">
                                <h3 class="mb-2">🗓 <?= e($date) ?></h3>
                                <?php foreach ($meals as $m): ?>
                                    <div class="flex-gap" style="justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
                                        <div>
                                            <span class="badge badge-green"><?= e(tMealType($m['meal_type'])) ?></span>
                                            <span style="font-weight:600;color:var(--primary);margin-inline-start:6px;">
                                                <?= e($m['recipe_title']) ?>
                                            </span>
                                            <div style="font-size:0.8rem;color:var(--text-muted);margin-top:2px;">
                                                🍽 <?= (int)$m['servings'] ?> <?= e(t('servings')) ?> · ⏱ <?= (int)$m['preparation_time'] + (int)$m['cooking_time'] ?> <?= e(t('minutes_short')) ?>
                                            </div>
                                        </div>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_meal">
                                            <input type="hidden" name="item_id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>">&times;</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
