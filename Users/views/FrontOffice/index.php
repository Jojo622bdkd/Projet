<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config.php';
require_once dirname(__DIR__, 2) . '/controllers/UsersController.php';
require_once NUTRITUNSI_ROOT . '/Recipes/models/RecipeModel.php';

$user = currentUser();

$recipeModel = new RecipeModel();
$featuredRecipes = array_slice($recipeModel->getAll('', '', '', true), 0, 3);

$pageTitle = t('nav_home');

require NUTRITUNSI_MODULE_DIR . '/views/partials/head.php';
require NUTRITUNSI_MODULE_DIR . '/views/partials/navbar.php';
?>

<!-- 1. Editorial Botanical Text-Based Hero -->
<section class="hero-botanical">
    <div class="hero-botanical-ring" aria-hidden="true"></div>

    <!-- Subtle Botanical Illustration (Start Side) -->
    <svg class="hero-botanical-shape hero-botanical-left" viewBox="0 0 260 260" fill="none" aria-hidden="true">
        <path d="M22 248C56 184 108 118 206 38" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M68 188C46 164 42 134 62 114C86 130 92 162 68 188Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.16"/>
        <path d="M98 156C124 140 156 142 174 162C150 182 118 180 98 156Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.12"/>
        <path d="M124 118C104 94 104 62 126 42C148 62 148 94 124 118Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.16"/>
        <path d="M156 88C182 74 214 78 232 100C208 118 176 114 156 88Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.12"/>
        <circle cx="84" cy="196" r="6" fill="currentColor" fill-opacity="0.28"/>
        <circle cx="142" cy="134" r="5" fill="currentColor" fill-opacity="0.24"/>
    </svg>

    <!-- Subtle Botanical Illustration (End Side) -->
    <svg class="hero-botanical-shape hero-botanical-right" viewBox="0 0 280 280" fill="none" aria-hidden="true">
        <path d="M254 18C208 92 146 154 54 226" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M206 84C230 108 234 140 212 162C188 144 184 110 206 84Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.14"/>
        <path d="M174 118C144 124 114 114 96 92C122 76 154 88 174 118Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.12"/>
        <path d="M138 158C160 182 162 214 140 234C116 216 116 182 138 158Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.16"/>
        <path d="M100 188C74 196 44 188 26 166C52 150 82 160 100 188Z" stroke="currentColor" stroke-width="1.8" fill="currentColor" fill-opacity="0.12"/>
        <circle cx="190" cy="70" r="6" fill="currentColor" fill-opacity="0.24"/>
        <circle cx="116" cy="146" r="5" fill="currentColor" fill-opacity="0.22"/>
    </svg>

    <div class="container">
        <div class="hero-botanical-inner">
            <span class="hero-eyebrow">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                <?= e(t('app_tagline')) ?>
            </span>

            <h1><?= e(t('home_hero_title')) ?></h1>
            <p class="hero-lead"><?= e(t('home_hero_sub')) ?></p>

            <div class="hero-actions">
                <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>" class="btn btn-primary btn-lg">
                    <?= e(t('home_explore_recipes')) ?>
                    <svg class="dir-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
                <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline btn-lg">
                    <?= e(t('home_discover_products')) ?>
                </a>
            </div>

            <div class="hero-pillars">
                <span class="hero-pillar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?= e(t('home_why_nutrition_title')) ?>
                </span>
                <span class="hero-pillar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?= e(t('home_why_local_title')) ?>
                </span>
                <span class="hero-pillar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?= e(t('home_why_planner_title')) ?>
                </span>
                <span class="hero-pillar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?= e(t('home_why_waste_title')) ?>
                </span>
            </div>
        </div>
    </div>
</section>

<main>
    <?php
    $flashes = getFlashes();
    if (!empty($flashes)):
    ?>
        <div class="container" style="padding-top:24px;">
            <div class="alerts-stack">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss="1" role="alert">
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="alert-close" aria-label="Close">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Why NutriTunsi Section -->
    <section class="home-section home-section-alt">
        <div class="container">
            <div class="home-section-head centered">
                <span class="section-eyebrow"><?= e(t('home_why_eyebrow')) ?></span>
                <h2><?= e(t('home_why_title')) ?></h2>
                <p><?= e(t('home_why_sub')) ?></p>
            </div>

            <div class="benefits-grid">
                <div class="benefit-card reveal is-visible">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20.94c1.5 0 2.75 1.06 4 1.06 3 0 6-8 6-12.22A4.91 4.91 0 0 0 17 5c-2.22 0-4 1.44-5 2-1-.56-2.78-2-5-2a4.9 4.9 0 0 0-5 4.78C2 14 5 22 8 22c1.25 0 2.5-1.06 4-1.06Z"/><path d="M10 2c1 .5 2 2 2 5"/></svg>
                    </div>
                    <h3><?= e(t('home_why_nutrition_title')) ?></h3>
                    <p><?= e(t('home_why_nutrition_desc')) ?></p>
                </div>

                <div class="benefit-card reveal is-visible">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8Z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2Z"/></svg>
                    </div>
                    <h3><?= e(t('home_why_local_title')) ?></h3>
                    <p><?= e(t('home_why_local_desc')) ?></p>
                </div>

                <div class="benefit-card reveal is-visible">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 19H4.815a1.83 1.83 0 0 1-1.57-.881 1.785 1.785 0 0 1-.004-1.784L7.196 9.5"/><path d="M11 19h8.2a1.8 1.8 0 0 0 1.55-.89 1.785 1.785 0 0 0-.004-1.78L16.8 9.5"/><path d="m14 16-3 3 3 3"/><path d="M8.293 13.596 7.196 9.5 3.1 10.598"/><path d="m9.344 5.811 1.093-1.892A1.83 1.83 0 0 1 11.985 3a1.784 1.784 0 0 1 1.546.888l3.943 6.843"/><path d="m13.378 9.633 4.096 1.098 1.097-4.096"/></svg>
                    </div>
                    <h3><?= e(t('home_why_waste_title')) ?></h3>
                    <p><?= e(t('home_why_waste_desc')) ?></p>
                </div>

                <div class="benefit-card reveal is-visible">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                    </div>
                    <h3><?= e(t('home_why_planner_title')) ?></h3>
                    <p><?= e(t('home_why_planner_desc')) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Featured Recipes Section -->
    <?php if (!empty($featuredRecipes)): ?>
        <section class="home-section">
            <div class="container">
                <div class="home-section-head">
                    <div>
                        <span class="section-eyebrow"><?= e(t('home_featured_eyebrow')) ?></span>
                        <h2><?= e(t('home_featured_title')) ?></h2>
                        <p><?= e(t('home_featured_sub')) ?></p>
                    </div>
                    <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>" class="btn btn-outline">
                        <?= e(t('home_see_all_recipes')) ?>
                        <svg class="dir-arrow" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="grid grid-3">
                    <?php foreach ($featuredRecipes as $r):
                        $rImg = mediaUrl($r['image']);
                        $totalMin = (int)$r['preparation_time'] + (int)$r['cooking_time'];
                    ?>
                        <article class="card card-hover recipe-card">
                            <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$r['id']])) ?>" class="card-media">
                                <?php if ($rImg): ?>
                                    <img src="<?= e($rImg) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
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
                                <p style="font-size:0.9rem;"><?= e(mb_strimwidth($r['description'], 0, 108, '...')) ?></p>
                                <div class="meta-row">
                                    <span>⏱ <?= $totalMin ?> <?= e(t('minutes_short')) ?></span>
                                    <span>🍽 <?= (int)$r['servings'] ?> <?= e(t('servings')) ?></span>
                                </div>
                            </div>
                            <div class="card-footer">
                                <span style="font-size:0.82rem;color:var(--text-muted);"><?= e($r['author_name']) ?></span>
                                <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/detail.php', ['id' => (int)$r['id']])) ?>" class="btn btn-primary btn-sm"><?= e(t('home_view_recipe')) ?></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Six Modules Showcase -->
    <section class="home-section home-section-alt">
        <div class="container">
            <div class="home-section-head centered">
                <span class="section-eyebrow"><?= e(t('home_modules_eyebrow')) ?></span>
                <h2><?= e(t('home_modules_title')) ?></h2>
                <p><?= e(t('home_modules_sub')) ?></p>
            </div>

            <div class="grid grid-3">
                <a href="<?= e($user ? moduleUrl('Users', 'views/FrontOffice/profile.php') : moduleUrl('Users', 'views/FrontOffice/register.php')) ?>" class="module-card card-hover">
                    <div class="module-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
                    </div>
                    <h3><?= e(t('nav_profile')) ?></h3>
                    <p><?= e(t('home_mod_profile_desc')) ?></p>
                    <span class="module-card-arrow"><?= e($user ? t('nav_profile') : t('nav_register')) ?> →</span>
                </a>

                <a href="<?= e(moduleUrl('Recipes', 'views/FrontOffice/index.php')) ?>" class="module-card card-hover">
                    <div class="module-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                    </div>
                    <h3><?= e(t('nav_recipes')) ?></h3>
                    <p><?= e(t('home_mod_recipes_desc')) ?></p>
                    <span class="module-card-arrow"><?= e(t('home_see_all_recipes')) ?> →</span>
                </a>

                <a href="<?= e(moduleUrl('Products', 'views/FrontOffice/index.php')) ?>" class="module-card card-hover">
                    <div class="module-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg>
                    </div>
                    <h3><?= e(t('nav_products')) ?></h3>
                    <p><?= e(t('home_mod_products_desc')) ?></p>
                    <span class="module-card-arrow"><?= e(t('home_discover_products')) ?> →</span>
                </a>

                <a href="<?= e(moduleUrl('Inventory', 'views/FrontOffice/index.php')) ?>" class="module-card card-hover">
                    <div class="module-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                    </div>
                    <h3><?= e(t('nav_inventory')) ?></h3>
                    <p><?= e(t('home_mod_inventory_desc')) ?></p>
                    <span class="module-card-arrow"><?= e(t('view')) ?> →</span>
                </a>

                <a href="<?= e(moduleUrl('Meal_Planner', 'views/FrontOffice/index.php')) ?>" class="module-card card-hover">
                    <div class="module-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                    </div>
                    <h3><?= e(t('nav_meal_planner')) ?></h3>
                    <p><?= e(t('home_mod_planner_desc')) ?></p>
                    <span class="module-card-arrow"><?= e(t('view')) ?> →</span>
                </a>

                <a href="<?= e(moduleUrl('Anti_Gaspillage', 'views/FrontOffice/index.php')) ?>" class="module-card card-hover">
                    <div class="module-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                    </div>
                    <h3><?= e(t('nav_anti_waste')) ?></h3>
                    <p><?= e(t('home_mod_waste_desc')) ?></p>
                    <span class="module-card-arrow"><?= e(t('view')) ?> →</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 5. How It Works Section -->
    <section class="home-section">
        <div class="container">
            <div class="home-section-head centered">
                <span class="section-eyebrow"><?= e(t('home_how_eyebrow')) ?></span>
                <h2><?= e(t('home_how_title')) ?></h2>
                <p><?= e(t('home_how_sub')) ?></p>
            </div>

            <div class="steps-grid">
                <div class="step-card">
                    <span class="step-number">01</span>
                    <h3><?= e(t('home_how_step1_title')) ?></h3>
                    <p><?= e(t('home_how_step1_desc')) ?></p>
                </div>
                <div class="step-card">
                    <span class="step-number">02</span>
                    <h3><?= e(t('home_how_step2_title')) ?></h3>
                    <p><?= e(t('home_how_step2_desc')) ?></p>
                </div>
                <div class="step-card">
                    <span class="step-number">03</span>
                    <h3><?= e(t('home_how_step3_title')) ?></h3>
                    <p><?= e(t('home_how_step3_desc')) ?></p>
                </div>
                <div class="step-card">
                    <span class="step-number">04</span>
                    <h3><?= e(t('home_how_step4_title')) ?></h3>
                    <p><?= e(t('home_how_step4_desc')) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Bottom CTA Banner -->
    <section class="home-section" style="padding-top:12px;">
        <div class="container">
            <div class="cta-banner">
                <div style="position:relative;z-index:1;">
                    <h2><?= e($user ? t('profile_title') : t('home_cta_title')) ?></h2>
                    <p><?= e($user ? t('home_mod_profile_desc') : t('home_cta_sub')) ?></p>
                </div>
                <div class="flex-gap" style="position:relative;z-index:1;">
                    <?php if ($user): ?>
                        <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/profile.php')) ?>" class="btn btn-fresh btn-lg"><?= e(t('nav_profile')) ?></a>
                        <?php if (isAdmin()): ?>
                            <a href="<?= e(moduleUrl('Users', 'views/BackOffice/index.php')) ?>" class="btn btn-ghost btn-lg"><?= e(t('nav_admin')) ?></a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/register.php')) ?>" class="btn btn-fresh btn-lg"><?= e(t('nav_register')) ?></a>
                        <a href="<?= e(moduleUrl('Users', 'views/FrontOffice/login.php')) ?>" class="btn btn-ghost btn-lg"><?= e(t('nav_login')) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require NUTRITUNSI_MODULE_DIR . '/views/partials/footer.php'; ?>
