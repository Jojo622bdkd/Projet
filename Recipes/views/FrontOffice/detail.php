<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/RecipesController.php';

$controller = new RecipesController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && inputStr($_POST, 'action') === 'delete') {
    $controller->handleDelete(false);
}

$id = inputInt($_GET, 'id');
$recipe = $id > 0 ? $controller->getDetail($id) : null;
if (!$recipe) {
    setFlash('error', t('recipes_not_found'));
    redirect(moduleUrl('Recipes', 'views/FrontOffice/index.php'));
}

$canEdit = $controller->canEdit($recipe);
$pageTitle = $recipe['title'];

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>"><?= e(t('nav_recipes')) ?></a>
            <span>/</span>
            <span><?= e($recipe['title']) ?></span>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <div class="card mb-3">
            <div class="card-media recipe-detail-media">
                <?php if ($img = mediaUrl($recipe['image'])): ?>
                    <img src="<?= e($img) ?>" alt="<?= e($recipe['title']) ?>">
                <?php else: ?>
                    <span style="font-size:4.5rem;">🍲</span>
                <?php endif; ?>
                <div class="recipe-card-meta-badges">
                    <span class="badge"><?= e(tCategory($recipe['category'])) ?></span>
                    <span class="badge badge-diff"><?= e(tDifficulty($recipe['difficulty'])) ?></span>
                </div>
            </div>
            <div class="card-body">
                <div class="page-header" style="margin-bottom:12px;">
                    <div>
                        <h1><?= e($recipe['title']) ?></h1>
                        <p class="mt-1"><?= e($recipe['description']) ?></p>
                    </div>
                    <?php if ($canEdit): ?>
                        <div class="flex-gap">
                            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/form.php', ['id' => (int)$recipe['id']])) ?>" class="btn btn-outline btn-sm">✏️ <?= e(t('edit')) ?></a>
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="recipe_id" value="<?= (int)$recipe['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= e(t('confirm_delete')) ?>">🗑 <?= e(t('delete')) ?></button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="grid grid-4 mt-2">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label"><?= e(t('recipes_prep_time')) ?></div>
                            <div class="stat-value" style="font-size:1.3rem;"><?= (int)$recipe['preparation_time'] ?> <?= e(t('minutes_short')) ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div>
                            <div class="stat-label"><?= e(t('recipes_cook_time')) ?></div>
                            <div class="stat-value" style="font-size:1.3rem;"><?= (int)$recipe['cooking_time'] ?> <?= e(t('minutes_short')) ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div>
                            <div class="stat-label"><?= e(t('recipes_difficulty')) ?></div>
                            <div class="stat-value" style="font-size:1.3rem;"><?= e(tDifficulty($recipe['difficulty'])) ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div>
                            <div class="stat-label"><?= e(t('servings')) ?></div>
                            <div class="stat-value" style="font-size:1.3rem;"><?= (int)$recipe['servings'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-2">🥕 <?= e(t('recipes_ingredients')) ?></h3>
                    <?php if (!empty($recipe['ingredients'])): ?>
                        <div class="table-wrap">
                            <table class="table" style="min-width:0;">
                                <thead>
                                    <tr>
                                        <th><?= e(t('recipes_ingredient_name')) ?></th>
                                        <th><?= e(t('quantity')) ?></th>
                                        <th><?= e(t('unit')) ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recipe['ingredients'] as $ing): ?>
                                        <tr>
                                            <td><?= e($ing['ingredient_name']) ?></td>
                                            <td><?= rtrim(rtrim((string)$ing['quantity'], '0'), '.') ?></td>
                                            <td><?= e($ing['unit']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (!empty($recipe['ingredients_data'])): ?>
                        <p><?= e($recipe['ingredients_data']) ?></p>
                    <?php else: ?>
                        <p class="text-muted"><?= e(t('none')) ?></p>
                    <?php endif; ?>

                    <h3 class="mt-3 mb-1">📊 <?= e(t('recipes_nutrition')) ?></h3>
                    <p><?= e($recipe['nutritional_information'] ?: t('none')) ?></p>

                    <h3 class="mt-2 mb-1">⚠️ <?= e(t('recipes_allergens')) ?></h3>
                    <p><span class="badge badge-amber"><?= e($recipe['allergens'] ?: t('none')) ?></span></p>

                    <p class="mt-3" style="font-size:0.86rem;"><?= e(t('recipes_author')) ?>: <strong><?= e($recipe['author_name']) ?></strong></p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3 class="mb-2">👩‍🍳 <?= e(t('recipes_instructions')) ?></h3>
                    <div class="recipe-step-text"><?= e($recipe['instructions']) ?></div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
