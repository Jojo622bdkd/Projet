<?php
declare(strict_types=1);

final class UserModel {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db();
    }

    public function getRoles(bool $publicOnly = false): array {
        if ($publicOnly) {
            $stmt = $this->pdo->prepare('SELECT id, name, description FROM roles WHERE name IN (?, ?) ORDER BY id ASC');
            $stmt->execute([ROLE_USER, ROLE_PRODUCER]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query('SELECT id, name, description FROM roles ORDER BY id ASC')->fetchAll();
    }

    public function getRoleById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name, description FROM roles WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.address, u.profile_image, u.status, u.created_at, u.updated_at,
                    r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAll(string $search = '', ?int $roleId = null): array {
        $sql = 'SELECT u.id, u.role_id, u.full_name, u.email, u.phone, u.address, u.profile_image, u.status, u.created_at,
                       r.name AS role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($roleId !== null && $roleId > 0) {
            $sql .= ' AND u.role_id = ?';
            $params[] = $roleId;
        }
        $sql .= ' ORDER BY u.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (role_id, full_name, email, password, phone, address, profile_image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$data['role_id'],
            trim($data['full_name']),
            strtolower(trim($data['email'])),
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['phone'] !== '' ? trim($data['phone']) : null,
            $data['address'] !== '' ? trim($data['address']) : null,
            $data['profile_image'] ?? null,
            $data['status'] ?? 'active',
        ]);
        $userId = (int)$this->pdo->lastInsertId();

        // Automatically create producer profile when registering as Partner Producer
        if (!empty($data['create_producer_profile'])) {
            $pStmt = $this->pdo->prepare(
                'INSERT INTO producers (user_id, business_name, description, phone, address, city, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $pStmt->execute([
                $userId,
                trim($data['business_name'] ?: $data['full_name']),
                '',
                $data['phone'] !== '' ? trim($data['phone']) : null,
                $data['address'] !== '' ? trim($data['address']) : null,
                trim($data['city'] ?: 'Tunis'),
                'active',
            ]);
        }

        return $userId;
    }

    public function updateProfile(int $id, array $data): bool {
        $fields = ['full_name = ?', 'phone = ?', 'address = ?'];
        $params = [
            trim($data['full_name']),
            $data['phone'] !== '' ? trim($data['phone']) : null,
            $data['address'] !== '' ? trim($data['address']) : null,
        ];
        if (!empty($data['profile_image'])) {
            $fields[] = 'profile_image = ?';
            $params[] = $data['profile_image'];
        }
        $params[] = $id;
        $stmt = $this->pdo->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?');
        return $stmt->execute($params);
    }

    public function verifyPassword(int $id, string $plain): bool {
        $stmt = $this->pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($plain, $hash);
    }

    public function updatePassword(int $id, string $newPlain): bool {
        $stmt = $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $stmt->execute([password_hash($newPlain, PASSWORD_BCRYPT), $id]);
    }

    public function adminUpdate(int $id, int $roleId, string $status): bool {
        $allowedStatus = ['active', 'inactive', 'suspended'];
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'active';
        }
        $stmt = $this->pdo->prepare('UPDATE users SET role_id = ?, status = ? WHERE id = ?');
        return $stmt->execute([$roleId, $status, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function getPlatformStats(): array {
        return [
            'users'     => (int)$this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'recipes'   => (int)$this->pdo->query('SELECT COUNT(*) FROM recipes WHERE status = "published"')->fetchColumn(),
            'products'  => (int)$this->pdo->query('SELECT COUNT(*) FROM local_products')->fetchColumn(),
            'producers' => (int)$this->pdo->query('SELECT COUNT(*) FROM producers WHERE status = "active"')->fetchColumn(),
            'offers'    => (int)$this->pdo->query('SELECT COUNT(*) FROM waste_offers WHERE status = "available" AND quantity_available > 0')->fetchColumn(),
        ];
    }
}
