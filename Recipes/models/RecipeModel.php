<?php
declare(strict_types=1);

require_once __DIR__ . '/Recipe.php';
require_once __DIR__ . '/RecipeIngredient.php';

final class RecipeModel {
    private PDO $pdo;

    public const CATEGORIES = Recipe::CATEGORIES;
    public const DIFFICULTIES = Recipe::DIFFICULTIES;

    public function __construct() {
        $this->pdo = db();
    }

    public function getAll(string $search = '', string $category = '', string $difficulty = '', bool $publishedOnly = true): array {
        $sql = 'SELECT r.*, u.full_name AS author_name,
                       (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.recipe_id = r.id) AS ingredient_count
                FROM recipes r
                INNER JOIN users u ON u.id = r.user_id
                WHERE 1=1';
        $params = [];

        if ($publishedOnly) {
            $sql .= ' AND r.status = "published"';
        }
        if ($search !== '') {
            $sql .= ' AND (r.title LIKE ? OR r.description LIKE ? OR r.ingredients_data LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($category !== '' && in_array($category, self::CATEGORIES, true)) {
            $sql .= ' AND r.category = ?';
            $params[] = $category;
        }
        if ($difficulty !== '' && in_array($difficulty, self::DIFFICULTIES, true)) {
            $sql .= ' AND r.difficulty = ?';
            $params[] = $difficulty;
        }

        $sql .= ' ORDER BY r.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $entity = Recipe::fromArray($row);
            return array_merge($entity->toArray(), [
                'author_name'      => $row['author_name'],
                'ingredient_count' => (int)$row['ingredient_count'],
            ]);
        }, $rows);
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, u.full_name AS author_name
             FROM recipes r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $entity = Recipe::fromArray($row);
        $recipe = array_merge($entity->toArray(), ['author_name' => $row['author_name']]);
        $recipe['ingredients'] = $this->getIngredients($id);
        return $recipe;
    }

    public function getIngredients(int $recipeId): array {
        $stmt = $this->pdo->prepare(
            'SELECT id, recipe_id, ingredient_name, quantity, unit, created_at
             FROM recipe_ingredients
             WHERE recipe_id = ?
             ORDER BY id ASC'
        );
        $stmt->execute([$recipeId]);
        $rows = $stmt->fetchAll();

        return array_map(
            fn(array $row): array => RecipeIngredient::fromArray($row)->toArray(),
            $rows
        );
    }

    public function create(array $data, array $ingredients): int {
        $this->pdo->beginTransaction();
        try {
            $summaryNames = array_filter(array_map(fn($i) => trim((string)($i['name'] ?? $i['ingredient_name'] ?? '')), $ingredients));
            $ingredientsData = implode(', ', $summaryNames);
            $data['ingredients_data'] = $ingredientsData !== '' ? $ingredientsData : ($data['ingredients_data'] ?? null);
            $recipe = Recipe::fromArray($data);

            $stmt = $this->pdo->prepare(
                'INSERT INTO recipes
                 (user_id, title, description, category, preparation_time, cooking_time, difficulty, servings,
                  instructions, ingredients_data, nutritional_information, allergens, image, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $recipe->getUserId(),
                $recipe->getTitle(),
                $recipe->getDescription(),
                $recipe->getCategory(),
                $recipe->getPreparationTime(),
                $recipe->getCookingTime(),
                $recipe->getDifficulty(),
                $recipe->getServings(),
                $recipe->getInstructions(),
                $recipe->getIngredientsData(),
                $recipe->getNutritionalInformation(),
                $recipe->getAllergens(),
                $recipe->getImage(),
                $recipe->getStatus(),
            ]);
            $recipeId = (int)$this->pdo->lastInsertId();
            $this->replaceIngredients($recipeId, $ingredients);
            $this->pdo->commit();
            return $recipeId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data, array $ingredients): bool {
        $this->pdo->beginTransaction();
        try {
            $summaryNames = array_filter(array_map(fn($i) => trim((string)($i['name'] ?? $i['ingredient_name'] ?? '')), $ingredients));
            $ingredientsData = implode(', ', $summaryNames);
            $data['ingredients_data'] = $ingredientsData !== '' ? $ingredientsData : null;
            $recipe = Recipe::fromArray($data);

            $fields = [
                'title = ?', 'description = ?', 'category = ?', 'preparation_time = ?',
                'cooking_time = ?', 'difficulty = ?', 'servings = ?', 'instructions = ?',
                'ingredients_data = ?', 'nutritional_information = ?', 'allergens = ?', 'status = ?'
            ];
            $params = [
                $recipe->getTitle(),
                $recipe->getDescription(),
                $recipe->getCategory(),
                $recipe->getPreparationTime(),
                $recipe->getCookingTime(),
                $recipe->getDifficulty(),
                $recipe->getServings(),
                $recipe->getInstructions(),
                $recipe->getIngredientsData(),
                $recipe->getNutritionalInformation(),
                $recipe->getAllergens(),
                $recipe->getStatus(),
            ];
            if ($recipe->getImage() !== null) {
                $fields[] = 'image = ?';
                $params[] = $recipe->getImage();
            }
            $params[] = $id;
            $stmt = $this->pdo->prepare('UPDATE recipes SET ' . implode(', ', $fields) . ' WHERE id = ?');
            $ok = $stmt->execute($params);

            $this->replaceIngredients($id, $ingredients);
            $this->pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function replaceIngredients(int $recipeId, array $ingredients): void {
        $del = $this->pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?');
        $del->execute([$recipeId]);

        $ins = $this->pdo->prepare(
            'INSERT INTO recipe_ingredients (recipe_id, ingredient_name, quantity, unit)
             VALUES (?, ?, ?, ?)'
        );
        foreach ($ingredients as $ing) {
            $item = RecipeIngredient::fromArray(array_merge($ing, ['recipe_id' => $recipeId]));
            if ($item->getIngredientName() === '') {
                continue;
            }
            $ins->execute([
                $item->getRecipeId(),
                $item->getIngredientName(),
                $item->getQuantity(),
                $item->getUnit(),
            ]);
        }
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM recipes WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
