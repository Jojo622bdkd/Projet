<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/MealPlannerController.php';

requireLogin();
$controller = new MealPlannerController();
$planId = inputInt($_GET, 'plan');
$data = $planId > 0 ? $controller->getShoppingData($planId) : null;

if (!$data) {
    setFlash('warning', t('no_results'));
    redirect(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php'));
}

$plan = $data['plan'];
$items = $data['items'];
$pageTitle = t('planner_shopping_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => (int)$plan['id']])) ?>"><?= e(t('nav_meal_planner')) ?></a>
            <span>/</span>
            <span><?= e(t('nav_shopping_list')) ?></span>
        </div>

        <div class="page-header">
            <div>
                <h1>🛒 <?= e(t('planner_shopping_title')) ?></h1>
                <p><?= e($plan['title']) ?> — <?= e(t('planner_shopping_sub')) ?></p>
            </div>
            <div class="flex-gap">
                <button type="button" class="btn btn-outline" onclick="window.print()">🖨 <?= e(t('planner_print')) ?></button>
                <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php', ['plan' => (int)$plan['id']])) ?>" class="btn btn-primary">← <?= e(t('back')) ?></a>
            </div>
        </div>

        <?php if (empty($items)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🛒</div>
                <p><?= e(t('planner_shopping_empty')) ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= e(t('recipes_ingredient_name')) ?></th>
                            <th><?= e(t('quantity')) ?></th>
                            <th><?= e(t('unit')) ?></th>
                            <th><?= e(t('nav_recipes')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <tr>
                                <td><strong><?= e($row['ingredient_name']) ?></strong></td>
                                <td><?= rtrim(rtrim(number_format((float)$row['total_quantity'], 2, '.', ''), '0'), '.') ?></td>
                                <td><?= e($row['unit']) ?></td>
                                <td><span class="badge badge-green"><?= (int)$row['recipe_count'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
