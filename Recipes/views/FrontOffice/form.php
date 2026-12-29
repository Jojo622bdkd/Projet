<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/RecipesController.php';

requireLogin();
$controller = new RecipesController();

$id = inputInt($_GET, 'id');
$existing = null;
if ($id > 0) {
    $existing = $controller->getDetail($id);
    if (!$existing) {
        setFlash('error', t('recipes_not_found'));
        redirect(moduleUrl('Recipes', 'views/FrontOffice/index.php'));
    }
    if (!$controller->canEdit($existing)) {
        setFlash('error', t('auth_forbidden'));
        redirect(moduleUrl('Recipes', 'views/FrontOffice/index.php'));
    }
}

$error = $controller->handleSave($existing);
$pageTitle = $existing ? t('recipes_edit') : t('recipes_new');

$ingredients = $existing['ingredients'] ?? [
    ['ingredient_name' => '', 'quantity' => '100', 'unit' => 'g'],
    ['ingredient_name' => '', 'quantity' => '1', 'unit' => 'pcs'],
];

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <h1><?= e($pageTitle) ?></h1>
            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline">← <?= e(t('back')) ?></a>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>
        <?php if ($error): ?>
            <div class="alert alert-error mb-2"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="form-card">
            <?= csrfField() ?>
            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label" for="title"><?= e(t('recipes_title_label')) ?></label>
                    <input class="form-control" type="text" id="title" name="title" required value="<?= e($existing['title'] ?? inputStr($_POST, 'title')) ?>">
                </div>

                <div class="form-group full">
                    <label class="form-label" for="description"><?= e(t('recipes_description')) ?></label>
                    <textarea class="form-control" id="description" name="description" required><?= e($existing['description'] ?? inputStr($_POST, 'description')) ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="category"><?= e(t('category')) ?></label>
                    <select class="form-control" id="category" name="category">
                        <?php foreach (RecipeModel::CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= ($existing['category'] ?? 'traditional') === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="difficulty"><?= e(t('recipes_difficulty')) ?></label>
                    <select class="form-control" id="difficulty" name="difficulty">
                        <?php foreach (RecipeModel::DIFFICULTIES as $diff): ?>
                            <option value="<?= e($diff) ?>" <?= ($existing['difficulty'] ?? 'easy') === $diff ? 'selected' : '' ?>><?= e(tDifficulty($diff)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="preparation_time"><?= e(t('recipes_prep_time')) ?> (<?= e(t('minutes_short')) ?>)</label>
                    <input class="form-control" type="number" min="0" id="preparation_time" name="preparation_time" value="<?= (int)($existing['preparation_time'] ?? 15) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="cooking_time"><?= e(t('recipes_cook_time')) ?> (<?= e(t('minutes_short')) ?>)</label>
                    <input class="form-control" type="number" min="0" id="cooking_time" name="cooking_time" value="<?= (int)($existing['cooking_time'] ?? 20) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="servings"><?= e(t('servings')) ?></label>
                    <input class="form-control" type="number" min="1" id="servings" name="servings" value="<?= (int)($existing['servings'] ?? 4) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="image"><?= e(t('image')) ?> (<?= e(t('optional')) ?>)</label>
                    <input class="form-control" type="file" id="image" name="image" accept="image/*">
                    <div class="form-help"><?= e(t('upload_image_hint')) ?></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nutritional_information"><?= e(t('recipes_nutrition')) ?></label>
                    <input class="form-control" type="text" id="nutritional_information" name="nutritional_information" placeholder="420 kcal | 18g protéines | ..." value="<?= e($existing['nutritional_information'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="allergens"><?= e(t('recipes_allergens')) ?></label>
                    <input class="form-control" type="text" id="allergens" name="allergens" placeholder="Gluten, Œufs..." value="<?= e($existing['allergens'] ?? '') ?>">
                </div>

                <?php if (isAdmin()): ?>
                    <div class="form-group">
                        <label class="form-label" for="status"><?= e(t('status')) ?></label>
                        <select class="form-control" id="status" name="status">
                            <?php foreach (['published', 'draft', 'archived'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($existing['status'] ?? 'published') === $st ? 'selected' : '' ?>><?= e(tStatus($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-group full">
                    <label class="form-label"><?= e(t('recipes_ingredients')) ?></label>
                    <div data-ingredients-list>
                        <?php foreach ($ingredients as $ing): ?>
                            <div class="ingredient-row">
                                <input class="form-control" type="text" name="ingredient_name[]" placeholder="<?= e(t('recipes_ingredient_name')) ?>" value="<?= e($ing['ingredient_name'] ?? '') ?>">
                                <input class="form-control" type="number" step="0.01" min="0" name="ingredient_quantity[]" placeholder="<?= e(t('quantity')) ?>" value="<?= e((string)($ing['quantity'] ?? '')) ?>">
                                <input class="form-control" type="text" name="ingredient_unit[]" placeholder="<?= e(t('unit')) ?>" value="<?= e($ing['unit'] ?? 'g') ?>">
                                <button type="button" class="btn btn-outline btn-sm" data-remove-ingredient>&times;</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm mt-1" data-add-ingredient>+ <?= e(t('recipes_add_ingredient')) ?></button>
                </div>

                <div class="form-group full">
                    <label class="form-label" for="instructions"><?= e(t('recipes_instructions')) ?></label>
                    <textarea class="form-control" id="instructions" name="instructions" style="min-height:150px;" required><?= e($existing['instructions'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="flex-gap mt-2">
                <button type="submit" class="btn btn-primary btn-lg"><?= e(t('save')) ?></button>
                <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline"><?= e(t('cancel')) ?></a>
            </div>
        </form>
    </div>
</main>

<template id="ingredient-row-template">
    <div class="ingredient-row">
        <input class="form-control" type="text" name="ingredient_name[]" placeholder="<?= e(t('recipes_ingredient_name')) ?>">
        <input class="form-control" type="number" step="0.01" min="0" name="ingredient_quantity[]" placeholder="<?= e(t('quantity')) ?>" value="100">
        <input class="form-control" type="text" name="ingredient_unit[]" placeholder="<?= e(t('unit')) ?>" value="g">
        <button type="button" class="btn btn-outline btn-sm" data-remove-ingredient>&times;</button>
    </div>
</template>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
