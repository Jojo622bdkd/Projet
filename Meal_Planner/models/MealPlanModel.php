<?php
declare(strict_types=1);

require_once __DIR__ . '/MealPlan.php';
require_once __DIR__ . '/MealPlanItem.php';

final class MealPlanModel {
    private PDO $pdo;

    public const MEAL_TYPES = MealPlanItem::MEAL_TYPES;

    public function __construct() {
        $this->pdo = db();
    }

    public function getPlansByUser(int $userId): array {
        $stmt = $this->pdo->prepare(
            'SELECT mp.*,
                    (SELECT COUNT(*) FROM meal_plan_items mpi WHERE mpi.meal_plan_id = mp.id) AS meal_count
             FROM meal_plans mp
             WHERE mp.user_id = ?
             ORDER BY mp.start_date DESC, mp.id DESC'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $entity = MealPlan::fromArray($row);
            return array_merge($entity->toArray(), ['meal_count' => (int)$row['meal_count']]);
        }, $rows);
    }

    public function getAllPlans(): array {
        $rows = $this->pdo->query(
            'SELECT mp.*, u.full_name AS owner_name,
                    (SELECT COUNT(*) FROM meal_plan_items mpi WHERE mpi.meal_plan_id = mp.id) AS meal_count
             FROM meal_plans mp
             INNER JOIN users u ON u.id = mp.user_id
             ORDER BY mp.start_date DESC'
        )->fetchAll();

        return array_map(static function (array $row): array {
            $entity = MealPlan::fromArray($row);
            return array_merge($entity->toArray(), [
                'owner_name' => $row['owner_name'],
                'meal_count' => (int)$row['meal_count'],
            ]);
        }, $rows);
    }

    public function findPlan(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM meal_plans WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? MealPlan::fromArray($row)->toArray() : null;
    }

    public function createPlan(array $data): int {
        $plan = MealPlan::fromArray($data);
        $stmt = $this->pdo->prepare(
            'INSERT INTO meal_plans (user_id, title, start_date, end_date, weekly_budget, notes)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $plan->getUserId(),
            $plan->getTitle(),
            $plan->getStartDate(),
            $plan->getEndDate(),
            $plan->getWeeklyBudget(),
            $plan->getNotes(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updatePlan(int $id, array $data): bool {
        $plan = MealPlan::fromArray($data);
        $stmt = $this->pdo->prepare(
            'UPDATE meal_plans SET title = ?, start_date = ?, end_date = ?, weekly_budget = ?, notes = ? WHERE id = ?'
        );
        return $stmt->execute([
            $plan->getTitle(),
            $plan->getStartDate(),
            $plan->getEndDate(),
            $plan->getWeeklyBudget(),
            $plan->getNotes(),
            $id,
        ]);
    }

    public function deletePlan(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM meal_plans WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function getPlanItems(int $planId): array {
        $stmt = $this->pdo->prepare(
            'SELECT mpi.*, r.title AS recipe_title, r.category AS recipe_category,
                    r.preparation_time, r.cooking_time
             FROM meal_plan_items mpi
             INNER JOIN recipes r ON r.id = mpi.recipe_id
             WHERE mpi.meal_plan_id = ?
             ORDER BY mpi.meal_date ASC, FIELD(mpi.meal_type, "breakfast", "lunch", "dinner")'
        );
        $stmt->execute([$planId]);
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $entity = MealPlanItem::fromArray($row);
            return array_merge($entity->toArray(), [
                'recipe_title'     => $row['recipe_title'],
                'recipe_category'  => $row['recipe_category'],
                'preparation_time' => (int)$row['preparation_time'],
                'cooking_time'     => (int)$row['cooking_time'],
            ]);
        }, $rows);
    }

    public function addMealItem(int $planId, int $recipeId, string $date, string $type, int $servings): int {
        $item = new MealPlanItem(
            mealPlanId: $planId,
            recipeId: $recipeId,
            mealDate: $date,
            mealType: $type,
            servings: $servings
        );
        $stmt = $this->pdo->prepare(
            'INSERT INTO meal_plan_items (meal_plan_id, recipe_id, meal_date, meal_type, servings)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $item->getMealPlanId(),
            $item->getRecipeId(),
            $item->getMealDate(),
            $item->getMealType(),
            $item->getServings(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function findMealItem(int $itemId): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT mpi.*, mp.user_id AS owner_id
             FROM meal_plan_items mpi
             INNER JOIN meal_plans mp ON mp.id = mpi.meal_plan_id
             WHERE mpi.id = ? LIMIT 1'
        );
        $stmt->execute([$itemId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $entity = MealPlanItem::fromArray($row);
        return array_merge($entity->toArray(), ['owner_id' => (int)$row['owner_id']]);
    }

    public function deleteMealItem(int $itemId): bool {
        $stmt = $this->pdo->prepare('DELETE FROM meal_plan_items WHERE id = ?');
        return $stmt->execute([$itemId]);
    }

    public function getAvailableRecipes(): array {
        return $this->pdo->query(
            'SELECT id, title, category, servings FROM recipes WHERE status = "published" ORDER BY title ASC'
        )->fetchAll();
    }

    /**
     * Dynamically aggregate shopping list from `meal_plan_items` + `recipe_ingredients` + `recipes`.
     * No shopping_lists table is used.
     */
    public function getDynamicShoppingList(int $planId): array {
        $stmt = $this->pdo->prepare(
            'SELECT ri.ingredient_name,
                    ri.unit,
                    SUM(ri.quantity * (mpi.servings / GREATEST(r.servings, 1))) AS total_quantity,
                    COUNT(DISTINCT mpi.recipe_id) AS recipe_count
             FROM meal_plan_items mpi
             INNER JOIN recipes r ON r.id = mpi.recipe_id
             INNER JOIN recipe_ingredients ri ON ri.recipe_id = r.id
             WHERE mpi.meal_plan_id = ?
             GROUP BY LOWER(ri.ingredient_name), LOWER(ri.unit), ri.ingredient_name, ri.unit
             ORDER BY ri.ingredient_name ASC'
        );
        $stmt->execute([$planId]);
        return $stmt->fetchAll();
    }
}
