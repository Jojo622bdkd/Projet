<?php
declare(strict_types=1);

require_once __DIR__ . '/Role.php';
require_once __DIR__ . '/User.php';

final class UserModel {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db();
    }

    public function getRoles(bool $publicOnly = false): array {
        if ($publicOnly) {
            $stmt = $this->pdo->prepare('SELECT id, name, description FROM roles WHERE name IN (?, ?) ORDER BY id ASC');
            $stmt->execute([ROLE_USER, ROLE_PRODUCER]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = $this->pdo->query('SELECT id, name, description FROM roles ORDER BY id ASC')->fetchAll();
        }
        return array_map(fn(array $row): array => Role::fromArray($row)->toArray(), $rows);
    }

    public function getRoleById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name, description FROM roles WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Role::fromArray($row)->toArray() : null;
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
        if (!$row) {
            return null;
        }
        $entity = User::fromArray($row);
        return array_merge($entity->toArray(true), ['role_name' => $row['role_name']]);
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
        if (!$row) {
            return null;
        }
        $entity = User::fromArray($row);
        return array_merge($entity->toArray(false), ['role_name' => $row['role_name']]);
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
        $rows = $stmt->fetchAll();

        return array_map(static function (array $row): array {
            $entity = User::fromArray($row);
            return array_merge($entity->toArray(false), ['role_name' => $row['role_name']]);
        }, $rows);
    }

    public function create(array $data): int {
        $user = User::fromArray($data);
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (role_id, full_name, email, password, phone, address, profile_image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user->getRoleId(),
            $user->getFullName(),
            $user->getEmail(),
            password_hash((string)$data['password'], PASSWORD_BCRYPT),
            $user->getPhone(),
            $user->getAddress(),
            $user->getProfileImage(),
            $user->getStatus(),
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
                trim(($data['business_name'] ?? '') !== '' ? $data['business_name'] : $user->getFullName()),
                '',
                $user->getPhone(),
                $user->getAddress(),
                trim(($data['city'] ?? '') !== '' ? $data['city'] : 'Tunis'),
                'active',
            ]);
        }

        return $userId;
    }

    public function updateProfile(int $id, array $data): bool {
        $user = User::fromArray($data);
        $fields = ['full_name = ?', 'phone = ?', 'address = ?'];
        $params = [
            $user->getFullName(),
            $user->getPhone(),
            $user->getAddress(),
        ];
        if ($user->getProfileImage() !== null) {
            $fields[] = 'profile_image = ?';
            $params[] = $user->getProfileImage();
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
        $user = (new User(id: $id, roleId: $roleId))->setStatus($status);
        $stmt = $this->pdo->prepare('UPDATE users SET role_id = ?, status = ? WHERE id = ?');
        return $stmt->execute([$user->getRoleId(), $user->getStatus(), $user->getId()]);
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
