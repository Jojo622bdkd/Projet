<?php
declare(strict_types=1);

final class WasteModel {
    private PDO $pdo;

    public const CATEGORIES = ['vegetables', 'fruits', 'bakery', 'dairy_eggs', 'grocery', 'other'];
    public const OFFER_STATUSES = ['available', 'reserved_out', 'expired', 'inactive'];

    public function __construct() {
        $this->pdo = db();
    }

    public function getOffers(string $search = '', string $city = '', string $category = '', bool $availableOnly = true, ?int $merchantId = null): array {
        $sql = 'SELECT wo.*, u.full_name AS merchant_name
                FROM waste_offers wo
                INNER JOIN users u ON u.id = wo.merchant_id
                WHERE 1=1';
        $params = [];

        if ($availableOnly) {
            $sql .= ' AND wo.status = "available" AND wo.quantity_available > 0';
        }
        if ($search !== '') {
            $sql .= ' AND (wo.title LIKE ? OR wo.description LIKE ? OR wo.store_name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($city !== '') {
            $sql .= ' AND wo.city = ?';
            $params[] = $city;
        }
        if ($category !== '' && in_array($category, self::CATEGORIES, true)) {
            $sql .= ' AND wo.category = ?';
            $params[] = $category;
        }
        if ($merchantId !== null && $merchantId > 0) {
            $sql .= ' AND wo.merchant_id = ?';
            $params[] = $merchantId;
        }

        $sql .= ' ORDER BY wo.pickup_date ASC, wo.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCities(): array {
        return $this->pdo->query('SELECT DISTINCT city FROM waste_offers ORDER BY city ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findOffer(int $id): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT wo.*, u.full_name AS merchant_name, u.phone AS merchant_phone
             FROM waste_offers wo
             INNER JOIN users u ON u.id = wo.merchant_id
             WHERE wo.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createOffer(array $data): int {
        $qty = max(0, (int)$data['quantity_available']);
        $status = $qty === 0 ? 'reserved_out' : ($data['status'] ?? 'available');
        $stmt = $this->pdo->prepare(
            'INSERT INTO waste_offers
             (merchant_id, title, description, store_name, address, city, category,
              original_price, discounted_price, quantity_available, pickup_time_start, pickup_time_end, pickup_date, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$data['merchant_id'],
            $data['title'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['store_name'],
            $data['address'],
            $data['city'],
            $data['category'],
            max(0, (float)$data['original_price']),
            max(0, (float)$data['discounted_price']),
            $qty,
            $data['pickup_time_start'],
            $data['pickup_time_end'],
            $data['pickup_date'],
            $data['image'] ?? null,
            $status,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateOffer(int $id, array $data): bool {
        $qty = max(0, (int)$data['quantity_available']);
        $status = $data['status'] ?? 'available';
        if ($qty === 0 && $status === 'available') {
            $status = 'reserved_out';
        } elseif ($qty > 0 && $status === 'reserved_out') {
            $status = 'available';
        }

        $fields = [
            'title = ?', 'description = ?', 'store_name = ?', 'address = ?', 'city = ?', 'category = ?',
            'original_price = ?', 'discounted_price = ?', 'quantity_available = ?',
            'pickup_time_start = ?', 'pickup_time_end = ?', 'pickup_date = ?', 'status = ?'
        ];
        $params = [
            $data['title'],
            $data['description'] !== '' ? $data['description'] : null,
            $data['store_name'],
            $data['address'],
            $data['city'],
            $data['category'],
            max(0, (float)$data['original_price']),
            max(0, (float)$data['discounted_price']),
            $qty,
            $data['pickup_time_start'],
            $data['pickup_time_end'],
            $data['pickup_date'],
            $status,
        ];
        if (!empty($data['image'])) {
            $fields[] = 'image = ?';
            $params[] = $data['image'];
        }
        $params[] = $id;
        $stmt = $this->pdo->prepare('UPDATE waste_offers SET ' . implode(', ', $fields) . ' WHERE id = ?');
        return $stmt->execute($params);
    }

    public function deleteOffer(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM waste_offers WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Atomically reserve an offer using row locking to prevent over-reservation.
     */
    public function reserveOffer(int $offerId, int $userId, int $quantity): bool {
        if ($quantity <= 0) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT quantity_available, status FROM waste_offers WHERE id = ? FOR UPDATE');
            $stmt->execute([$offerId]);
            $offer = $stmt->fetch();

            if (!$offer || $offer['status'] !== 'available' || (int)$offer['quantity_available'] < $quantity) {
                $this->pdo->rollBack();
                return false;
            }

            $newQty = (int)$offer['quantity_available'] - $quantity;
            $newStatus = $newQty === 0 ? 'reserved_out' : 'available';

            $upd = $this->pdo->prepare('UPDATE waste_offers SET quantity_available = ?, status = ? WHERE id = ?');
            $upd->execute([$newQty, $newStatus, $offerId]);

            $ins = $this->pdo->prepare(
                'INSERT INTO waste_reservations (offer_id, user_id, quantity, reservation_status, reservation_date)
                 VALUES (?, ?, ?, "confirmed", NOW())'
            );
            $ins->execute([$offerId, $userId, $quantity]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Cancel reservation atomically and restore offer stock.
     */
    public function cancelReservation(int $reservationId, ?int $onlyUserId = null): bool {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT wr.*, wo.merchant_id
                 FROM waste_reservations wr
                 INNER JOIN waste_offers wo ON wo.id = wr.offer_id
                 WHERE wr.id = ? FOR UPDATE'
            );
            $stmt->execute([$reservationId]);
            $res = $stmt->fetch();

            if (!$res || $res['reservation_status'] === 'cancelled' || $res['reservation_status'] === 'picked_up') {
                $this->pdo->rollBack();
                return false;
            }
            if ($onlyUserId !== null && (int)$res['user_id'] !== $onlyUserId && (int)$res['merchant_id'] !== $onlyUserId) {
                $this->pdo->rollBack();
                return false;
            }

            $updRes = $this->pdo->prepare('UPDATE waste_reservations SET reservation_status = "cancelled" WHERE id = ?');
            $updRes->execute([$reservationId]);

            $updOffer = $this->pdo->prepare(
                'UPDATE waste_offers
                 SET quantity_available = quantity_available + ?,
                     status = CASE WHEN status = "reserved_out" THEN "available" ELSE status END
                 WHERE id = ?'
            );
            $updOffer->execute([(int)$res['quantity'], (int)$res['offer_id']]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function markPickedUp(int $reservationId, int $actorId, bool $isAdmin): bool {
        $stmt = $this->pdo->prepare(
            'SELECT wr.id, wo.merchant_id
             FROM waste_reservations wr
             INNER JOIN waste_offers wo ON wo.id = wr.offer_id
             WHERE wr.id = ? AND wr.reservation_status IN ("pending", "confirmed") LIMIT 1'
        );
        $stmt->execute([$reservationId]);
        $row = $stmt->fetch();
        if (!$row || (!$isAdmin && (int)$row['merchant_id'] !== $actorId)) {
            return false;
        }
        $upd = $this->pdo->prepare('UPDATE waste_reservations SET reservation_status = "picked_up" WHERE id = ?');
        return $upd->execute([$reservationId]);
    }

    public function getReservationsByUser(int $userId): array {
        $stmt = $this->pdo->prepare(
            'SELECT wr.*, wo.title, wo.store_name, wo.city, wo.discounted_price, wo.pickup_date, wo.pickup_time_start, wo.pickup_time_end
             FROM waste_reservations wr
             INNER JOIN waste_offers wo ON wo.id = wr.offer_id
             WHERE wr.user_id = ?
             ORDER BY wr.reservation_date DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getReservationsForMerchant(?int $merchantId = null): array {
        $sql = 'SELECT wr.*, wo.title, wo.store_name, wo.city, wo.discounted_price, wo.merchant_id,
                       u.full_name AS customer_name, u.email AS customer_email
                FROM waste_reservations wr
                INNER JOIN waste_offers wo ON wo.id = wr.offer_id
                INNER JOIN users u ON u.id = wr.user_id';
        $params = [];
        if ($merchantId !== null) {
            $sql .= ' WHERE wo.merchant_id = ?';
            $params[] = $merchantId;
        }
        $sql .= ' ORDER BY wr.reservation_date DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function discountPercent(float|string $orig, float|string $disc): int {
        $o = (float)$orig;
        $d = (float)$disc;
        if ($o <= 0 || $d >= $o) {
            return 0;
        }
        return (int)round((($o - $d) / $o) * 100);
    }
}
