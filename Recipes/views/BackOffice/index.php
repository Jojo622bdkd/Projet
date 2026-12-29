<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/RecipesController.php';

requireRole([ROLE_ADMIN]);
$controller = new RecipesController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->handleDelete(true);
}
$data = $controller->getListData(false);

$pageTitle = t('recipes_admin_title');
$adminHeading = t('recipes_admin_title');
$adminSubheading = t('recipes_sub');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/admin_sidebar.php';
?>
<div class="mb-2 flex-gap" style="justify-content:space-between;">
    <form method="get" class="flex-gap">
        <input class="form-control" style="width:260px;" type="text" name="q" value="<?= e($data['search']) ?>" placeholder="<?= e(t('recipes_search_placeholder')) ?>">
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('filter')) ?></button>
    </form>
    <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/form.php')) ?>" class="btn btn-primary btn-sm">+ <?= e(t('recipes_new')) ?></a>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(t('recipes_title_label')) ?></th>
                <th><?= e(t('category')) ?></th>
                <th><?= e(t('recipes_difficulty')) ?></th>
                <th><?= e(t('recipes_author')) ?></th>
                <th><?= e(t('status')) ?></th>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['recipes'] as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><strong><?= e($r['title']) ?></strong></td>
                    <td><?= e(tCategory($r['category'])) ?></td>
                    <td><?= e(tDifficulty($r['difficulty'])) ?></td>
                    <td><?= e($r['author_name']) ?></td>
                    <td><span class="badge <?= $r['status'] === 'published' ? 'badge-green' : 'badge-amber' ?>"><?= e(tStatus($r['status'])) ?></span></td>
                    <td>
                        <div class="table-actions">
                            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$r['id']])) ?>" class="btn btn-outline btn-sm"><?= e(t('view')) ?></a>
                            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/form.php', ['id' => (int)$r['id']])) ?>" class="btn btn-secondary btn-sm"><?= e(t('edit')) ?></a>
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="recipe_id" value="<?= (int)$r['id'] ?>">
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
