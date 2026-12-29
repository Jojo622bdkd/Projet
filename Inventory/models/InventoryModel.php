<?php
declare(strict_types=1);

final class InventoryModel {
    private PDO $pdo;

    public const CATEGORIES = ['vegetables', 'fruits', 'bakery', 'dairy_eggs', 'legumes', 'cereals', 'grocery', 'other'];

    public function __construct() {
        $this->pdo = db();
    }

    public function getItemsByUser(int $userId, string $filter = 'all'): array {
        $sql = 'SELECT * FROM inventory_items WHERE user_id = ?';
        $params = [$userId];

        if ($filter === 'expired') {
            $sql .= ' AND expiration_date IS NOT NULL AND expiration_date < CURDATE()';
        } elseif ($filter === 'soon') {
            $sql .= ' AND expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 5 DAY)';
        }

        $sql .= ' ORDER BY (expiration_date IS NULL) ASC, expiration_date ASC, id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAllItems(): array {
        return $this->pdo->query(
            'SELECT i.*, u.full_name AS owner_name, u.email AS owner_email
             FROM inventory_items i
             INNER JOIN users u ON u.id = i.user_id
             ORDER BY (i.expiration_date IS NULL) ASC, i.expiration_date ASC'
        )->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM inventory_items WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO inventory_items (user_id, name, category, quantity, unit, expiration_date, purchase_date, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$data['user_id'],
            $data['name'],
            $data['category'],
            (float)$data['quantity'],
            $data['unit'],
            $data['expiration_date'] !== '' ? $data['expiration_date'] : null,
            $data['purchase_date'] !== '' ? $data['purchase_date'] : null,
            $data['notes'] !== '' ? $data['notes'] : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE inventory_items
             SET name = ?, category = ?, quantity = ?, unit = ?, expiration_date = ?, purchase_date = ?, notes = ?
             WHERE id = ?'
        );
        return $stmt->execute([
            $data['name'],
            $data['category'],
            (float)$data['quantity'],
            $data['unit'],
            $data['expiration_date'] !== '' ? $data['expiration_date'] : null,
            $data['purchase_date'] !== '' ? $data['purchase_date'] : null,
            $data['notes'] !== '' ? $data['notes'] : null,
            $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM inventory_items WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function getStats(int $userId): array {
        $stmt = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN expiration_date IS NOT NULL AND expiration_date < CURDATE() THEN 1 ELSE 0 END) AS expired,
                SUM(CASE WHEN expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 5 DAY) THEN 1 ELSE 0 END) AS soon
             FROM inventory_items
             WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: [];
        return [
            'total'   => (int)($row['total'] ?? 0),
            'expired' => (int)($row['expired'] ?? 0),
            'soon'    => (int)($row['soon'] ?? 0),
        ];
    }

    public function getRecipeIdeas(int $userId): array {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.suggestion_reason, p.created_at,
                    i.id AS inventory_item_id, i.name AS item_name, i.expiration_date,
                    r.id AS recipe_id, r.title AS recipe_title, r.category AS recipe_category,
                    r.preparation_time, r.cooking_time
             FROM pantry_recipe_ideas p
             INNER JOIN inventory_items i ON i.id = p.inventory_item_id
             INNER JOIN recipes r ON r.id = p.recipe_id
             WHERE i.user_id = ?
             ORDER BY (i.expiration_date IS NULL) ASC, i.expiration_date ASC, p.created_at DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Match user's inventory items against actual `recipe_ingredients` rows
     * (and recipe titles as a secondary match) and store suggestions in `pantry_recipe_ideas`.
     */
    public function generateRecipeIdeas(int $userId): int {
        $items = $this->getItemsByUser($userId);
        if (empty($items)) {
            return 0;
        }

        $rows = $this->pdo->query(
            'SELECT r.id AS recipe_id, r.title, ri.ingredient_name
             FROM recipes r
             INNER JOIN recipe_ingredients ri ON ri.recipe_id = r.id
             WHERE r.status = "published"'
        )->fetchAll();

        // Group authoritative ingredient names by recipe
        $recipeMap = [];
        foreach ($rows as $row) {
            $rid = (int)$row['recipe_id'];
            if (!isset($recipeMap[$rid])) {
                $recipeMap[$rid] = [
                    'title'       => $row['title'],
                    'ingredients' => [],
                ];
            }
            $recipeMap[$rid]['ingredients'][] = $row['ingredient_name'];
        }

        $ins = $this->pdo->prepare(
            'INSERT IGNORE INTO pantry_recipe_ideas (inventory_item_id, recipe_id, suggestion_reason)
             VALUES (?, ?, ?)'
        );

        $added = 0;
        foreach ($items as $item) {
            $needle = mb_strtolower(trim($item['name']));
            if (mb_strlen($needle) < 3) {
                continue;
            }
            $firstWord = explode(' ', $needle)[0];
            if (mb_strlen($firstWord) < 3) {
                $firstWord = $needle;
            }

            foreach ($recipeMap as $recipeId => $recipe) {
                $matchedIngredient = null;
                foreach ($recipe['ingredients'] as $ingName) {
                    $ingLower = mb_strtolower(trim($ingName));
                    if (
                        str_contains($ingLower, $needle)
                        || str_contains($needle, $ingLower)
                        || str_contains($ingLower, $firstWord)
                    ) {
                        $matchedIngredient = $ingName;
                        break;
                    }
                }

                if ($matchedIngredient === null) {
                    continue;
                }

                $reason = 'Matches ingredient: ' . $matchedIngredient
                    . (!empty($item['expiration_date']) ? ' (exp: ' . $item['expiration_date'] . ')' : '');
                $ins->execute([(int)$item['id'], $recipeId, $reason]);
                $added += $ins->rowCount();
            }
        }
        return $added;
    }

    public static function expiryStatus(?string $date): string {
        if (!$date) {
            return 'none';
        }
        $today = new DateTimeImmutable('today');
        $exp = new DateTimeImmutable($date);
        $diff = (int)$today->diff($exp)->format('%r%a');
        if ($diff < 0) return 'expired';
        if ($diff <= 5) return 'soon';
        return 'fresh';
    }
}
