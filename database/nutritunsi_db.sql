-- ============================================================================
-- NutriTunsi - Unified Relational Database Schema & Seed Data
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Total Tables: EXACTLY 12 (2 per module)
--   Module 1 (Users):           roles, users
--   Module 2 (Recipes):         recipes, recipe_ingredients
--   Module 3 (Products):        producers, local_products
--   Module 4 (Inventory):       inventory_items, pantry_recipe_ideas
--   Module 5 (Meal_Planner):    meal_plans, meal_plan_items
--   Module 6 (Anti_Gaspillage): waste_offers, waste_reservations
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+01:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `nutritunsi_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `nutritunsi_db`;



-- ============================================================================
-- MODULE 1: USERS (Tables 1 & 2)
-- ============================================================================

-- Table 1: roles
CREATE TABLE `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 2: users
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `address` VARCHAR(255) DEFAULT NULL,
    `profile_image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_id` (`role_id`),
    KEY `idx_users_status` (`status`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 2: RECIPES (Tables 3 & 4)
-- ============================================================================

-- Table 3: recipes
CREATE TABLE `recipes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `preparation_time` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `cooking_time` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `difficulty` ENUM('easy', 'medium', 'hard') NOT NULL DEFAULT 'easy',
    `servings` TINYINT UNSIGNED NOT NULL DEFAULT 4,
    `instructions` TEXT NOT NULL,
    `ingredients_data` TEXT DEFAULT NULL,
    `nutritional_information` VARCHAR(255) DEFAULT NULL,
    `allergens` VARCHAR(255) DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('published', 'draft', 'archived') NOT NULL DEFAULT 'published',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipes_user_id` (`user_id`),
    KEY `idx_recipes_category` (`category`),
    KEY `idx_recipes_difficulty` (`difficulty`),
    KEY `idx_recipes_status` (`status`),
    CONSTRAINT `fk_recipes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 4: recipe_ingredients
CREATE TABLE `recipe_ingredients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipe_id` INT UNSIGNED NOT NULL,
    `ingredient_name` VARCHAR(150) NOT NULL,
    `quantity` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `unit` VARCHAR(40) NOT NULL DEFAULT 'g',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipe_ingredients_recipe_id` (`recipe_id`),
    KEY `idx_recipe_ingredients_name` (`ingredient_name`),
    CONSTRAINT `fk_recipe_ingredients_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 3: PRODUCTS (Tables 5 & 6)
-- ============================================================================

-- Table 5: producers
CREATE TABLE `producers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `business_name` VARCHAR(160) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `address` VARCHAR(255) DEFAULT NULL,
    `city` VARCHAR(100) NOT NULL,
    `profile_image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'pending', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_producers_user_id` (`user_id`),
    KEY `idx_producers_city` (`city`),
    KEY `idx_producers_status` (`status`),
    CONSTRAINT `fk_producers_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 6: local_products
CREATE TABLE `local_products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `producer_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `category` VARCHAR(80) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `quantity` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `unit` VARCHAR(40) NOT NULL DEFAULT 'kg',
    `image` VARCHAR(255) DEFAULT NULL,
    `is_seasonal` TINYINT(1) NOT NULL DEFAULT 0,
    `season` ENUM('spring', 'summer', 'autumn', 'winter', 'all_year') NOT NULL DEFAULT 'all_year',
    `harvest_region` VARCHAR(120) DEFAULT NULL,
    `availability_status` ENUM('available', 'low_stock', 'out_of_stock') NOT NULL DEFAULT 'available',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_local_products_producer_id` (`producer_id`),
    KEY `idx_local_products_category` (`category`),
    KEY `idx_local_products_seasonal` (`is_seasonal`, `season`),
    KEY `idx_local_products_availability` (`availability_status`),
    CONSTRAINT `fk_local_products_producer`
        FOREIGN KEY (`producer_id`) REFERENCES `producers` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 4: INVENTORY (Tables 7 & 8)
-- ============================================================================

-- Table 7: inventory_items
CREATE TABLE `inventory_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    `unit` VARCHAR(40) NOT NULL DEFAULT 'pcs',
    `expiration_date` DATE DEFAULT NULL,
    `purchase_date` DATE DEFAULT NULL,
    `notes` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_inventory_items_user_id` (`user_id`),
    KEY `idx_inventory_items_category` (`category`),
    KEY `idx_inventory_items_expiration` (`expiration_date`),
    CONSTRAINT `fk_inventory_items_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 8: pantry_recipe_ideas
CREATE TABLE `pantry_recipe_ideas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `inventory_item_id` INT UNSIGNED NOT NULL,
    `recipe_id` INT UNSIGNED NOT NULL,
    `suggestion_reason` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pantry_item_recipe` (`inventory_item_id`, `recipe_id`),
    KEY `idx_pantry_recipe_ideas_recipe_id` (`recipe_id`),
    CONSTRAINT `fk_pantry_ideas_inventory`
        FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pantry_ideas_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 5: MEAL PLANNER (Tables 9 & 10)
-- ============================================================================

-- Table 9: meal_plans
CREATE TABLE `meal_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `weekly_budget` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_plans_user_id` (`user_id`),
    KEY `idx_meal_plans_dates` (`start_date`, `end_date`),
    CONSTRAINT `fk_meal_plans_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 10: meal_plan_items
CREATE TABLE `meal_plan_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `meal_plan_id` INT UNSIGNED NOT NULL,
    `recipe_id` INT UNSIGNED NOT NULL,
    `meal_date` DATE NOT NULL,
    `meal_type` ENUM('breakfast', 'lunch', 'dinner') NOT NULL DEFAULT 'lunch',
    `servings` TINYINT UNSIGNED NOT NULL DEFAULT 2,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_plan_items_plan_id` (`meal_plan_id`),
    KEY `idx_meal_plan_items_recipe_id` (`recipe_id`),
    KEY `idx_meal_plan_items_date` (`meal_date`, `meal_type`),
    CONSTRAINT `fk_meal_plan_items_plan`
        FOREIGN KEY (`meal_plan_id`) REFERENCES `meal_plans` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_meal_plan_items_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 6: ANTI_GASPILLAGE (Tables 11 & 12)
-- ============================================================================

-- Table 11: waste_offers
CREATE TABLE `waste_offers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `merchant_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `store_name` VARCHAR(150) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `original_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `discounted_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `quantity_available` INT UNSIGNED NOT NULL DEFAULT 0,
    `pickup_time_start` TIME NOT NULL,
    `pickup_time_end` TIME NOT NULL,
    `pickup_date` DATE NOT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('available', 'reserved_out', 'expired', 'inactive') NOT NULL DEFAULT 'available',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_waste_offers_merchant_id` (`merchant_id`),
    KEY `idx_waste_offers_city` (`city`),
    KEY `idx_waste_offers_status` (`status`),
    KEY `idx_waste_offers_pickup_date` (`pickup_date`),
    CONSTRAINT `fk_waste_offers_merchant`
        FOREIGN KEY (`merchant_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 12: waste_reservations
CREATE TABLE `waste_reservations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `offer_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `reservation_status` ENUM('pending', 'confirmed', 'picked_up', 'cancelled') NOT NULL DEFAULT 'confirmed',
    `reservation_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_waste_reservations_offer_id` (`offer_id`),
    KEY `idx_waste_reservations_user_id` (`user_id`),
    KEY `idx_waste_reservations_status` (`reservation_status`),
    CONSTRAINT `fk_waste_reservations_offer`
        FOREIGN KEY (`offer_id`) REFERENCES `waste_offers` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_waste_reservations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- 1. Roles (EXACTLY 3)
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'Admin', 'Full administrative access across all NutriTunsi modules.'),
(2, 'User', 'Consumer account: recipes, products, inventory, meal plans, and waste reservations.'),
(3, 'Partner Producer', 'Local Tunisian producer or merchant managing products and anti-waste offers.');

-- 2. Users
-- Demo credentials:
--   Admin:            admin@nutritunsi.tn    / Admin@2026
--   User:             user@nutritunsi.tn     / User@2026
--   Partner Producer: producer@nutritunsi.tn / Producer@2026
--   Partner Producer: nabeul@nutritunsi.tn   / Producer@2026
INSERT INTO `users` (`id`, `role_id`, `full_name`, `email`, `password`, `phone`, `address`, `profile_image`, `status`) VALUES
(1, 1, 'Dr. Amira Trabelsi', 'admin@nutritunsi.tn', '$2y$10$eZfAjisNp6GvDgZoS.BmS.XgXc8GtEicHoLl38mubXD8BmhUsBeCy', '+216 71 200 100', 'Avenue Habib Bourguiba, Tunis', NULL, 'active'),
(2, 2, 'Mehdi Ben Amor', 'user@nutritunsi.tn', '$2y$10$xiwSqMjHm9UAxieQt8F/2eWhesNK0xoitUV/Z0qKYcO5aXRj2NJ1G', '+216 52 440 210', 'La Marsa, Tunis', NULL, 'active'),
(3, 3, 'Youssef Belhadj', 'producer@nutritunsi.tn', '$2y$10$Ce0YtdLmgnkr3VXcDf0rLeDRkyUmbFScrnJgu0KrunUjc7E5icxlq', '+216 78 460 120', 'Route de Dougga, Téboursouk', NULL, 'active'),
(4, 3, 'Salma Gargouri', 'nabeul@nutritunsi.tn', '$2y$10$Ce0YtdLmgnkr3VXcDf0rLeDRkyUmbFScrnJgu0KrunUjc7E5icxlq', '+216 72 285 410', 'Avenue Taieb Mhiri, Nabeul', NULL, 'active');

-- 3. Recipes
INSERT INTO `recipes` (`id`, `user_id`, `title`, `description`, `category`, `preparation_time`, `cooking_time`, `difficulty`, `servings`, `instructions`, `ingredients_data`, `nutritional_information`, `allergens`, `image`, `status`) VALUES
(1, 1, 'Lablabi Tunisien Équilibré', 'Soupe traditionnelle tunisienne aux pois chiches, cumin, huile d''olive vierge extra et pain complet rassis pour éviter le gaspillage.', 'traditional', 15, 45, 'easy', 4,
'1. Faire tremper les pois chiches une nuit.\n2. Les cuire avec l''ail écrasé et le cumin jusqu''à tendreté.\n3. Disposer le pain complet rassis en morceaux dans chaque bol.\n4. Verser le bouillon chaud avec les pois chiches.\n5. Ajouter harissa, huile d''olive, jus de citron et un œuf poché.',
'Pois chiches, pain complet, huile d''olive, ail, cumin, harissa, citron, œufs',
'420 kcal | 18g protéines | 54g glucides | 14g lipides | 11g fibres',
'Gluten, Œufs', 'Recipes/views/assets/img/recipes/lablabi.jpg', 'published'),

(2, 1, 'Salade Méchouia de Saison', 'Salade tunisienne grillée aux poivrons, tomates et oignons, relevée d''huile d''olive AOP et de câpres.', 'salad', 15, 25, 'easy', 4,
'1. Griller les poivrons, tomates et oignons au four ou sur le grill.\n2. Laisser refroidir dans un sac couvert puis peler.\n3. Hacher finement ou écraser grossièrement.\n4. Assaisonner avec ail, carvi, sel et huile d''olive extra vierge.\n5. Garnir d''olives et de câpres.',
'Poivrons verts, tomates, oignons, ail, huile d''olive, câpres, olives',
'190 kcal | 4g protéines | 14g glucides | 13g lipides | 5g fibres',
'Aucun', 'Recipes/views/assets/img/recipes/mechouia.jpg', 'published'),

(3, 1, 'Chorba Frik aux Légumes du Terroir', 'Soupe nourrissante à base de blé vert concassé (frik), pois chiches, céleri et concentré de tomate.', 'soup', 15, 40, 'medium', 4,
'1. Faire revenir l''oignon et le céleri dans l''huile d''olive.\n2. Ajouter le concentré de tomate, les épices et les pois chiches.\n3. Verser 1,5L d''eau et porter à ébullition.\n4. Incorporer le frik rincé et laisser mijoter 25 minutes.\n5. Servir avec du citron frais et de la coriandre.',
'Frik (blé vert), pois chiches, tomates, céleri, oignon, coriandre, huile d''olive',
'310 kcal | 12g protéines | 46g glucides | 8g lipides | 9g fibres',
'Gluten', 'Recipes/views/assets/img/recipes/chorba-frik.jpg', 'published'),

(4, 2, 'Couscous aux Légumes & Pois Chiches', 'Version légère et végétarienne du grand classique tunisien, riche en fibres et légumes de saison.', 'traditional', 25, 50, 'medium', 6,
'1. Préparer le bouillon avec oignon, concentré de tomate, curcuma et huile d''olive.\n2. Ajouter courge, carottes, navets et pois chiches.\n3. Cuire la semoule complète à la vapeur en deux temps.\n4. Beurrer légèrement à l''huile d''olive et arroser de bouillon.\n5. Dresser avec les légumes fondants.',
'Semoule complète, courge, carottes, pois chiches, navets, oignon, huile d''olive',
'460 kcal | 15g protéines | 72g glucides | 11g lipides | 12g fibres',
'Gluten', 'Recipes/views/assets/img/recipes/couscous.jpg', 'published'),

(5, 2, 'Bol Énergétique Dattes Deglet Nour & Orge', 'Petit-déjeuner tunisien naturellement sucré à l''orge perlé (dchicha), dattes de Tozeur, miel et amandes.', 'breakfast', 10, 15, 'easy', 2,
'1. Rincer l''orge perlé et le cuire doucement dans l''eau ou le lait.\n2. Couper les dattes Deglet Nour en dés.\n3. Servir chaud avec les dattes, un filet de miel et des amandes concassées.',
'Orge perlé, dattes Deglet Nour, lait, miel, amandes',
'380 kcal | 11g protéines | 62g glucides | 10g lipides | 8g fibres',
'Gluten, Lactose, Fruits à coque', 'Recipes/views/assets/img/recipes/deglet-nour-bowl.jpg', 'published'),

(6, 1, 'Shakshuka Verte aux Épinards & Œufs', 'Poêlée rapide d''épinards frais, herbes aromatiques et œufs de ferme pour un dîner anti-gaspi.', 'dinner', 10, 15, 'easy', 2,
'1. Faire revenir l''ail et l''oignon émincés dans l''huile d''olive.\n2. Ajouter les épinards frais et laisser fondre.\n3. Assaisonner au cumin et poivre noir.\n4. Creuser des puits et y casser les œufs.\n5. Couvrir 5 minutes jusqu''à cuisson des blancs.',
'Épinards, œufs, oignon, ail, huile d''olive, cumin',
'290 kcal | 17g protéines | 9g glucides | 20g lipides | 4g fibres',
'Œufs', 'Recipes/views/assets/img/recipes/green-shakshuka.jpg', 'published');

-- 4. Recipe Ingredients
INSERT INTO `recipe_ingredients` (`recipe_id`, `ingredient_name`, `quantity`, `unit`) VALUES
(1, 'Pois chiches secs', 300.00, 'g'),
(1, 'Pain complet rassis', 200.00, 'g'),
(1, 'Huile d''olive extra vierge', 4.00, 'tbsp'),
(1, 'Œufs', 4.00, 'pcs'),
(1, 'Cumin moulu', 2.00, 'tsp'),
(1, 'Citron', 1.00, 'pcs'),
(2, 'Poivrons verts', 500.00, 'g'),
(2, 'Tomates mûres', 400.00, 'g'),
(2, 'Oignon', 1.00, 'pcs'),
(2, 'Huile d''olive extra vierge', 3.00, 'tbsp'),
(2, 'Câpres', 2.00, 'tbsp'),
(3, 'Frik (blé vert concassé)', 150.00, 'g'),
(3, 'Pois chiches cuits', 150.00, 'g'),
(3, 'Tomates mûres', 300.00, 'g'),
(3, 'Céleri', 2.00, 'pcs'),
(3, 'Coriandre fraîche', 1.00, 'bunch'),
(4, 'Semoule complète', 500.00, 'g'),
(4, 'Courge', 400.00, 'g'),
(4, 'Carottes', 300.00, 'g'),
(4, 'Pois chiches cuits', 200.00, 'g'),
(4, 'Huile d''olive extra vierge', 4.00, 'tbsp'),
(5, 'Orge perlé (dchicha)', 120.00, 'g'),
(5, 'Dattes Deglet Nour', 100.00, 'g'),
(5, 'Lait', 400.00, 'ml'),
(5, 'Miel sauvage', 2.00, 'tbsp'),
(5, 'Amandes', 30.00, 'g'),
(6, 'Épinards frais', 300.00, 'g'),
(6, 'Œufs', 4.00, 'pcs'),
(6, 'Oignon', 1.00, 'pcs'),
(6, 'Ail', 2.00, 'cloves'),
(6, 'Huile d''olive extra vierge', 2.00, 'tbsp');

-- 5. Producers
INSERT INTO `producers` (`id`, `user_id`, `business_name`, `description`, `phone`, `address`, `city`, `profile_image`, `status`) VALUES
(1, 3, 'Domaine Belhadj - Terroir de Téboursouk', 'Oléiculteurs familiaux produisant huile d''olive extra vierge AOP, orge local et miel de montagne.', '+216 78 460 120', 'Route de Dougga km 4', 'Téboursouk', NULL, 'active'),
(2, 4, 'Coopérative Cap Bon Saveurs', 'Artisans de Nabeul spécialisés en harissa séchée au soleil, eau de fleur d''oranger et produits de saison.', '+216 72 285 410', 'Avenue Taieb Mhiri 18', 'Nabeul', NULL, 'active');

-- 6. Local Products (includes seasonal products via is_seasonal + season + harvest_region)
INSERT INTO `local_products` (`id`, `producer_id`, `name`, `description`, `category`, `price`, `quantity`, `unit`, `image`, `is_seasonal`, `season`, `harvest_region`, `availability_status`) VALUES
(1, 1, 'Huile d''Olive Extra Vierge AOP Téboursouk', 'Pressée à froid à partir d''olives Chetoui récoltées à la main, riche en polyphénols.', 'oils', 24.50, 45.00, 'bottle', 'Products/views/assets/img/products/olive-oil.jpg', 1, 'winter', 'Béja', 'available'),
(2, 1, 'Orge Perlé de Béja (Dchicha)', 'Céréale ancestrale du Nord-Ouest tunisien, indice glycémique bas et riche en fibres.', 'cereals', 4.20, 80.00, 'kg', 'Products/views/assets/img/products/pearl-barley.jpg', 0, 'all_year', 'Béja', 'available'),
(3, 1, 'Miel Sauvage de Romarin & Thym', 'Miel pur de montagne récolté dans la dorsale tunisienne sans additifs.', 'honey', 32.00, 12.00, 'jar', 'Products/views/assets/img/products/wild-honey.jpg', 1, 'spring', 'Siliana', 'low_stock'),
(4, 2, 'Harissa Artisanale de Nabeul', 'Piments Baklouti séchés au soleil et broyés à la meule avec ail et coriandre.', 'spices', 6.80, 60.00, 'jar', 'Products/views/assets/img/products/harissa.jpg', 1, 'summer', 'Nabeul', 'available'),
(5, 2, 'Eau de Fleur d''Oranger (Zahr)', 'Distillation artisanale à la vapeur de fleurs de bigaradiers du Cap Bon.', 'artisanal', 8.50, 35.00, 'bottle', 'Products/views/assets/img/products/orange-blossom-water.jpg', 1, 'spring', 'Cap Bon', 'available'),
(6, 2, 'Oranges Maltaises Bio', 'Oranges juteuses et parfumées cueillies à maturité dans les vergers de Nabeul.', 'fruits', 3.40, 120.00, 'kg', 'Products/views/assets/img/products/maltese-oranges.jpg', 1, 'winter', 'Nabeul', 'available'),
(7, 2, 'Poivrons Verts de Plein Champ', 'Poivrons frais croquants parfaits pour la salade méchouia et la cuisine méditerranéenne.', 'vegetables', 2.90, 50.00, 'kg', 'Products/views/assets/img/products/green-peppers.jpg', 1, 'summer', 'Nabeul', 'available');

-- 7. Inventory Items
INSERT INTO `inventory_items` (`id`, `user_id`, `name`, `category`, `quantity`, `unit`, `expiration_date`, `purchase_date`, `notes`) VALUES
(1, 2, 'Pain complet', 'bakery', 1.00, 'pcs', DATE_ADD(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'À consommer rapidement en lablabi'),
(2, 2, 'Œufs', 'dairy_eggs', 6.00, 'pcs', DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Œufs fermiers'),
(3, 2, 'Épinards frais', 'vegetables', 350.00, 'g', DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Laver avant cuisson'),
(4, 2, 'Pois chiches secs', 'legumes', 800.00, 'g', DATE_ADD(CURDATE(), INTERVAL 180 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Placard sec'),
(5, 2, 'Dattes Deglet Nour', 'fruits', 400.00, 'g', DATE_ADD(CURDATE(), INTERVAL 60 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Boîte entamée'),
(6, 2, 'Lait demi-écrémé', 'dairy_eggs', 1.00, 'l', DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Vérifier la date avant usage');

-- 8. Pantry Recipe Ideas
INSERT INTO `pantry_recipe_ideas` (`inventory_item_id`, `recipe_id`, `suggestion_reason`) VALUES
(1, 1, 'Utilise parfaitement votre pain complet avant péremption.'),
(2, 6, 'Idéal pour consommer vos œufs frais et épinards rapidement.'),
(3, 6, 'Recette express à base d''épinards frais.'),
(4, 1, 'Les pois chiches secs sont la base du lablabi.'),
(5, 5, 'Valorise vos dattes Deglet Nour au petit-déjeuner.');

-- 9. Meal Plans
INSERT INTO `meal_plans` (`id`, `user_id`, `title`, `start_date`, `end_date`, `weekly_budget`, `notes`) VALUES
(1, 2, 'Semaine Équilibrée Méditerranéenne', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 120.00, 'Privilégier les légumes de saison et les recettes anti-gaspillage.');

-- 10. Meal Plan Items
INSERT INTO `meal_plan_items` (`meal_plan_id`, `recipe_id`, `meal_date`, `meal_type`, `servings`) VALUES
(1, 5, CURDATE(), 'breakfast', 2),
(1, 1, CURDATE(), 'lunch', 2),
(1, 6, CURDATE(), 'dinner', 2),
(1, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'lunch', 4),
(1, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'dinner', 2),
(1, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'lunch', 4);

-- 11. Waste Offers
INSERT INTO `waste_offers` (`id`, `merchant_id`, `title`, `description`, `store_name`, `address`, `city`, `category`, `original_price`, `discounted_price`, `quantity_available`, `pickup_time_start`, `pickup_time_end`, `pickup_date`, `image`, `status`) VALUES
(1, 3, 'Panier Légumes du Terroir', 'Cagette de 4 kg de légumes frais de fin de marché (tomates, courgettes, carottes, poivrons).', 'Marché Vert Belhadj', 'Avenue de la Liberté 42', 'Tunis', 'vegetables', 18.00, 6.50, 8, '17:00:00', '19:30:00', CURDATE(), NULL, 'available'),
(2, 4, 'Sachet Boulangerie Complète', 'Assortiment de pains complets et semoule du jour encore excellents.', 'Fournil du Cap Bon', 'Rue des Jasmins 12', 'Nabeul', 'bakery', 10.00, 3.50, 5, '18:30:00', '20:30:00', CURDATE(), NULL, 'available'),
(3, 4, 'Lot Agrumes & Oranges Maltaises', 'Filet de 5 kg d''oranges maltaises légèrement marquées mais très juteuses.', 'Vergers de Nabeul', 'Route de Hammamet km 2', 'Nabeul', 'fruits', 16.00, 6.00, 10, '16:00:00', '19:00:00', DATE_ADD(CURDATE(), INTERVAL 1 DAY), NULL, 'available'),
(4, 3, 'Panier Epicerie Anti-Gaspi', 'Conserves artisanales et bocaux à date courte (harissa, olives, miel).', 'Épicerie Téboursouk Bio', 'Rue de la République 9', 'Téboursouk', 'grocery', 25.00, 10.00, 4, '15:00:00', '18:00:00', DATE_ADD(CURDATE(), INTERVAL 1 DAY), NULL, 'available');

-- 12. Waste Reservations
INSERT INTO `waste_reservations` (`id`, `offer_id`, `user_id`, `quantity`, `reservation_status`, `reservation_date`) VALUES
(1, 1, 2, 1, 'confirmed', NOW()),
(2, 2, 2, 1, 'picked_up', DATE_SUB(NOW(), INTERVAL 1 DAY));
