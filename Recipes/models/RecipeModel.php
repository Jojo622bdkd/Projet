<?php
declare(strict_types=1);

final class RecipeModel {
    private PDO $pdo;

    public const CATEGORIES = ['traditional', 'salad', 'soup', 'breakfast', 'dinner', 'dessert'];
    public const DIFFICULTIES = ['easy', 'medium', 'hard'];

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
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, u.full_name AS author_name
             FROM recipes r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $recipe = $stmt->fetch();
        if (!$recipe) {
            return null;
        }
        $recipe['ingredients'] = $this->getIngredients($id);
        return $recipe;
    }

    public function getIngredients(int $recipeId): array {
        $stmt = $this->pdo->prepare(
            'SELECT id, recipe_id, ingredient_name, quantity, unit
             FROM recipe_ingredients
             WHERE recipe_id = ?
             ORDER BY id ASC'
        );
        $stmt->execute([$recipeId]);
        return $stmt->fetchAll();
    }

    public function create(array $data, array $ingredients): int {
        $this->pdo->beginTransaction();
        try {
            $summaryNames = array_filter(array_map(fn($i) => trim((string)$i['name']), $ingredients));
            $ingredientsData = implode(', ', $summaryNames);

            $stmt = $this->pdo->prepare(
                'INSERT INTO recipes
                 (user_id, title, description, category, preparation_time, cooking_time, difficulty, servings,
                  instructions, ingredients_data, nutritional_information, allergens, image, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int)$data['user_id'],
                $data['title'],
                $data['description'],
                $data['category'],
                (int)$data['preparation_time'],
                (int)$data['cooking_time'],
                $data['difficulty'],
                max(1, (int)$data['servings']),
                $data['instructions'],
                $ingredientsData !== '' ? $ingredientsData : ($data['ingredients_data'] ?? null),
                $data['nutritional_information'] !== '' ? $data['nutritional_information'] : null,
                $data['allergens'] !== '' ? $data['allergens'] : null,
                $data['image'] ?? null,
                $data['status'] ?? 'published',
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
            $summaryNames = array_filter(array_map(fn($i) => trim((string)$i['name']), $ingredients));
            $ingredientsData = implode(', ', $summaryNames);

            $fields = [
                'title = ?', 'description = ?', 'category = ?', 'preparation_time = ?',
                'cooking_time = ?', 'difficulty = ?', 'servings = ?', 'instructions = ?',
                'ingredients_data = ?', 'nutritional_information = ?', 'allergens = ?', 'status = ?'
            ];
            $params = [
                $data['title'],
                $data['description'],
                $data['category'],
                (int)$data['preparation_time'],
                (int)$data['cooking_time'],
                $data['difficulty'],
                max(1, (int)$data['servings']),
                $data['instructions'],
                $ingredientsData !== '' ? $ingredientsData : null,
                $data['nutritional_information'] !== '' ? $data['nutritional_information'] : null,
                $data['allergens'] !== '' ? $data['allergens'] : null,
                $data['status'] ?? 'published',
            ];
            if (!empty($data['image'])) {
                $fields[] = 'image = ?';
                $params[] = $data['image'];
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
            $name = trim((string)($ing['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qty = max(0, (float)($ing['quantity'] ?? 0));
            $unit = trim((string)($ing['unit'] ?? 'g')) ?: 'g';
            $ins->execute([$recipeId, $name, $qty, $unit]);
        }
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM recipes WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
