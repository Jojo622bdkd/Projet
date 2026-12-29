<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/RecipesController.php';

$controller = new RecipesController();
$data = $controller->getListData(true);
$pageTitle = t('recipes_title');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>
<main class="page-main">
    <div class="container">
        <div class="page-header">
            <div>
                <h1><?= e(t('recipes_title')) ?></h1>
                <p><?= e(t('recipes_sub')) ?></p>
            </div>
            <?php if (isLoggedIn()): ?>
                <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/form.php')) ?>" class="btn btn-primary">+ <?= e(t('recipes_new')) ?></a>
            <?php endif; ?>
        </div>

        <?php require NUTRITUNSI_MODULE_DIR . '/views/partials/alerts.php'; ?>

        <form method="get" class="filter-bar">
            <div class="filter-group">
                <label class="form-label"><?= e(t('search')) ?></label>
                <input class="form-control" type="text" name="q" value="<?= e($data['search']) ?>" placeholder="<?= e(t('recipes_search_placeholder')) ?>">
            </div>
            <div class="filter-group" style="max-width:200px;">
                <label class="form-label"><?= e(t('category')) ?></label>
                <select class="form-control" name="category">
                    <option value=""><?= e(t('all')) ?></option>
                    <?php foreach ($data['categories'] as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $data['category'] === $cat ? 'selected' : '' ?>><?= e(tCategory($cat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="max-width:180px;">
                <label class="form-label"><?= e(t('recipes_difficulty')) ?></label>
                <select class="form-control" name="difficulty">
                    <option value=""><?= e(t('all')) ?></option>
                    <?php foreach ($data['difficulties'] as $diff): ?>
                        <option value="<?= e($diff) ?>" <?= $data['difficulty'] === $diff ? 'selected' : '' ?>><?= e(tDifficulty($diff)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(t('filter')) ?></button>
            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline"><?= e(t('reset')) ?></a>
        </form>

        <?php if (empty($data['recipes'])): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🍲</div>
                <p><?= e(t('no_results')) ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($data['recipes'] as $r): ?>
                    <article class="card card-hover recipe-card">
                        <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$r['id']])) ?>" class="card-media">
                            <?php if ($img = mediaUrl($r['image'])): ?>
                                <img src="<?= e($img) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
                            <?php else: ?>
                                🍲
                            <?php endif; ?>
                            <div class="recipe-card-meta-badges">
                                <span class="badge"><?= e(tCategory($r['category'])) ?></span>
                                <span class="badge badge-diff"><?= e(tDifficulty($r['difficulty'])) ?></span>
                            </div>
                        </a>
                        <div class="card-body">
                            <h3 style="margin-bottom:8px;">
                                <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$r['id']])) ?>"><?= e($r['title']) ?></a>
                            </h3>
                            <p style="font-size:0.9rem;"><?= e(mb_strimwidth($r['description'], 0, 115, '...')) ?></p>
                            <div class="meta-row">
                                <span>⏱ <?= (int)$r['preparation_time'] + (int)$r['cooking_time'] ?> <?= e(t('minutes_short')) ?></span>
                                <span>🍽 <?= (int)$r['servings'] ?> <?= e(t('servings')) ?></span>
                                <span>🥕 <?= (int)$r['ingredient_count'] ?></span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <span style="font-size:0.82rem;color:var(--text-muted);"><?= e($r['author_name']) ?></span>
                            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$r['id']])) ?>" class="btn btn-primary btn-sm"><?= e(t('home_view_recipe')) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
