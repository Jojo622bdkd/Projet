<?php
declare(strict_types=1);

final class ProductModel {
    private PDO $pdo;

    public const CATEGORIES = ['oils', 'cereals', 'honey', 'spices', 'artisanal', 'fruits', 'vegetables', 'other'];
    public const SEASONS = ['all_year', 'spring', 'summer', 'autumn', 'winter'];
    public const STATUSES = ['available', 'low_stock', 'out_of_stock'];

    public function __construct() {
        $this->pdo = db();
    }

    public function getProducts(string $search = '', string $category = '', string $season = '', bool $seasonalOnly = false, ?int $producerId = null): array {
        $sql = 'SELECT lp.*, pr.business_name, pr.city AS producer_city, pr.user_id AS producer_user_id
                FROM local_products lp
                INNER JOIN producers pr ON pr.id = lp.producer_id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (lp.name LIKE ? OR lp.description LIKE ? OR lp.harvest_region LIKE ? OR pr.business_name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($category !== '' && in_array($category, self::CATEGORIES, true)) {
            $sql .= ' AND lp.category = ?';
            $params[] = $category;
        }
        if ($season !== '' && in_array($season, self::SEASONS, true)) {
            $sql .= ' AND lp.season = ?';
            $params[] = $season;
        }
        if ($seasonalOnly) {
            $sql .= ' AND lp.is_seasonal = 1';
        }
        if ($producerId !== null && $producerId > 0) {
            $sql .= ' AND lp.producer_id = ?';
            $params[] = $producerId;
        }

        $sql .= ' ORDER BY lp.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findProduct(int $id): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT lp.*, pr.business_name, pr.description AS producer_desc, pr.phone AS producer_phone,
                    pr.address AS producer_address, pr.city AS producer_city, pr.user_id AS producer_user_id
             FROM local_products lp
             INNER JOIN producers pr ON pr.id = lp.producer_id
             WHERE lp.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getProducers(bool $activeOnly = true): array {
        $sql = 'SELECT pr.*, u.full_name, u.email,
                       (SELECT COUNT(*) FROM local_products lp WHERE lp.producer_id = pr.id) AS product_count
                FROM producers pr
                INNER JOIN users u ON u.id = pr.user_id';
        if ($activeOnly) {
            $sql .= ' WHERE pr.status = "active"';
        }
        $sql .= ' ORDER BY pr.created_at DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findProducerByUserId(int $userId): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM producers WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function ensureProducerProfile(int $userId): array {
        $existing = $this->findProducerByUserId($userId);
        if ($existing) {
            return $existing;
        }
        $user = currentUser();
        $stmt = $this->pdo->prepare(
            'INSERT INTO producers (user_id, business_name, description, phone, address, city, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $user['full_name'] ?? 'Producer',
            '',
            $user['phone'] ?? null,
            $user['address'] ?? null,
            'Tunis',
            'active',
        ]);
        return $this->findProducerByUserId($userId);
    }

    public function updateProducer(int $id, array $data): bool {
        $fields = ['business_name = ?', 'description = ?', 'phone = ?', 'address = ?', 'city = ?'];
        $params = [
            $data['business_name'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['phone'] !== '' ? $data['phone'] : null,
            $data['address'] !== '' ? $data['address'] : null,
            $data['city'],
        ];
        if (!empty($data['profile_image'])) {
            $fields[] = 'profile_image = ?';
            $params[] = $data['profile_image'];
        }
        $params[] = $id;
        $stmt = $this->pdo->prepare('UPDATE producers SET ' . implode(', ', $fields) . ' WHERE id = ?');
        return $stmt->execute($params);
    }

    public function createProduct(array $data): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO local_products
             (producer_id, name, description, category, price, quantity, unit, image, is_seasonal, season, harvest_region, availability_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$data['producer_id'],
            $data['name'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['category'],
            (float)$data['price'],
            (float)$data['quantity'],
            $data['unit'],
            $data['image'] ?? null,
            !empty($data['is_seasonal']) ? 1 : 0,
            $data['season'],
            $data['harvest_region'] !== '' ? $data['harvest_region'] : null,
            $data['availability_status'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateProduct(int $id, array $data): bool {
        $fields = [
            'name = ?', 'description = ?', 'category = ?', 'price = ?', 'quantity = ?', 'unit = ?',
            'is_seasonal = ?', 'season = ?', 'harvest_region = ?', 'availability_status = ?'
        ];
        $params = [
            $data['name'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['category'],
            (float)$data['price'],
            (float)$data['quantity'],
            $data['unit'],
            !empty($data['is_seasonal']) ? 1 : 0,
            $data['season'],
            $data['harvest_region'] !== '' ? $data['harvest_region'] : null,
            $data['availability_status'],
        ];
        if (!empty($data['image'])) {
            $fields[] = 'image = ?';
            $params[] = $data['image'];
        }
        $params[] = $id;
        $stmt = $this->pdo->prepare('UPDATE local_products SET ' . implode(', ', $fields) . ' WHERE id = ?');
        return $stmt->execute($params);
    }

    public function deleteProduct(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM local_products WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
