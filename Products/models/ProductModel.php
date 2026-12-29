<?php
declare(strict_types=1);

require_once __DIR__ . '/Producer.php';
require_once __DIR__ . '/LocalProduct.php';

final class ProductModel {
    private PDO $pdo;

    public const CATEGORIES = LocalProduct::CATEGORIES;
    public const SEASONS = LocalProduct::SEASONS;
    public const STATUSES = LocalProduct::STATUSES;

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
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $entity = LocalProduct::fromArray($row);
            return array_merge($entity->toArray(), [
                'business_name'    => $row['business_name'],
                'producer_city'    => $row['producer_city'],
                'producer_user_id' => (int)$row['producer_user_id'],
            ]);
        }, $rows);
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
        if (!$row) {
            return null;
        }
        $entity = LocalProduct::fromArray($row);
        return array_merge($entity->toArray(), [
            'business_name'    => $row['business_name'],
            'producer_desc'    => $row['producer_desc'],
            'producer_phone'   => $row['producer_phone'],
            'producer_address' => $row['producer_address'],
            'producer_city'    => $row['producer_city'],
            'producer_user_id' => (int)$row['producer_user_id'],
        ]);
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
        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map(static function (array $row): array {
            $entity = Producer::fromArray($row);
            return array_merge($entity->toArray(), [
                'full_name'     => $row['full_name'],
                'email'         => $row['email'],
                'product_count' => (int)$row['product_count'],
            ]);
        }, $rows);
    }

    public function findProducerByUserId(int $userId): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM producers WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? Producer::fromArray($row)->toArray() : null;
    }

    public function ensureProducerProfile(int $userId): array {
        $existing = $this->findProducerByUserId($userId);
        if ($existing) {
            return $existing;
        }
        $user = currentUser();
        $producer = new Producer(
            userId: $userId,
            businessName: (string)($user['full_name'] ?? 'Producer'),
            description: '',
            phone: $user['phone'] ?? null,
            address: $user['address'] ?? null,
            city: 'Tunis',
            status: 'active'
        );
        $stmt = $this->pdo->prepare(
            'INSERT INTO producers (user_id, business_name, description, phone, address, city, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $producer->getUserId(),
            $producer->getBusinessName(),
            $producer->getDescription() ?? '',
            $producer->getPhone(),
            $producer->getAddress(),
            $producer->getCity(),
            $producer->getStatus(),
        ]);
        return $this->findProducerByUserId($userId);
    }

    public function updateProducer(int $id, array $data): bool {
        $producer = Producer::fromArray($data);
        $fields = ['business_name = ?', 'description = ?', 'phone = ?', 'address = ?', 'city = ?'];
        $params = [
            $producer->getBusinessName(),
            $producer->getDescription(),
            $producer->getPhone(),
            $producer->getAddress(),
            $producer->getCity(),
        ];
        if ($producer->getProfileImage() !== null) {
            $fields[] = 'profile_image = ?';
            $params[] = $producer->getProfileImage();
        }
        $params[] = $id;
        $stmt = $this->pdo->prepare('UPDATE producers SET ' . implode(', ', $fields) . ' WHERE id = ?');
        return $stmt->execute($params);
    }

    public function createProduct(array $data): int {
        $product = LocalProduct::fromArray($data);
        $stmt = $this->pdo->prepare(
            'INSERT INTO local_products
             (producer_id, name, description, category, price, quantity, unit, image, is_seasonal, season, harvest_region, availability_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $product->getProducerId(),
            $product->getName(),
            $product->getDescription(),
            $product->getCategory(),
            $product->getPrice(),
            $product->getQuantity(),
            $product->getUnit(),
            $product->getImage(),
            $product->isSeasonal() ? 1 : 0,
            $product->getSeason(),
            $product->getHarvestRegion(),
            $product->getAvailabilityStatus(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateProduct(int $id, array $data): bool {
        $product = LocalProduct::fromArray($data);
        $fields = [
            'name = ?', 'description = ?', 'category = ?', 'price = ?', 'quantity = ?', 'unit = ?',
            'is_seasonal = ?', 'season = ?', 'harvest_region = ?', 'availability_status = ?'
        ];
        $params = [
            $product->getName(),
            $product->getDescription(),
            $product->getCategory(),
            $product->getPrice(),
            $product->getQuantity(),
            $product->getUnit(),
            $product->isSeasonal() ? 1 : 0,
            $product->getSeason(),
            $product->getHarvestRegion(),
            $product->getAvailabilityStatus(),
        ];
        if ($product->getImage() !== null) {
            $fields[] = 'image = ?';
            $params[] = $product->getImage();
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
