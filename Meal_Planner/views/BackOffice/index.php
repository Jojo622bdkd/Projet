<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/MealPlannerController.php';

requireRole([ROLE_ADMIN]);
$controller = new MealPlannerController();
$controller->handleActions(true);
$data = $controller->getAdminData();

$pageTitle = t('planner_admin_title');
$adminHeading = t('planner_admin_title');
$adminSubheading = t('planner_sub');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_sidebar.php';
?>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('planner_plan_title')) ?></th>
                <th><?= e(t('auth_full_name')) ?></th>
                <th><?= e(t('planner_start_date')) ?></th>
                <th><?= e(t('planner_end_date')) ?></th>
                <th><?= e(t('planner_budget')) ?></th>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['plans'] as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td><strong><?= e($p['title']) ?></strong></td>
                    <td><?= e($p['owner_name']) ?></td>
                    <td><?= e($p['start_date']) ?></td>
                    <td><?= e($p['end_date']) ?></td>
                    <td><?= e(formatPrice($p['weekly_budget'])) ?></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/shopping.php', ['plan' => (int)$p['id']])) ?>" class="btn btn-outline btn-sm"><?= e(t('nav_shopping_list')) ?></a>
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_plan">
                                <input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>"><?= e(t('delete')) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_footer.php'; ?>
