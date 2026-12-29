<?php
declare(strict_types=1);

/**
 * Entity class representing the `users` database table.
 */
final class User {
    public const STATUSES = ['active', 'inactive', 'suspended'];

    private ?int $id;
    private int $roleId;
    private string $fullName;
    private string $email;
    private ?string $password;
    private ?string $phone;
    private ?string $address;
    private ?string $profileImage;
    private string $status;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $roleId = 0,
        string $fullName = '',
        string $email = '',
        ?string $password = null,
        ?string $phone = null,
        ?string $address = null,
        ?string $profileImage = null,
        string $status = 'active',
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->roleId = $roleId;
        $this->fullName = trim($fullName);
        $this->email = strtolower(trim($email));
        $this->password = $password;
        $this->phone = ($phone !== null && trim($phone) !== '') ? trim($phone) : null;
        $this->address = ($address !== null && trim($address) !== '') ? trim($address) : null;
        $this->profileImage = ($profileImage !== null && trim($profileImage) !== '') ? trim($profileImage) : null;
        $this->status = in_array($status, self::STATUSES, true) ? $status : 'active';
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['role_id'] ?? 0),
            (string)($data['full_name'] ?? ''),
            (string)($data['email'] ?? ''),
            array_key_exists('password', $data) && $data['password'] !== null ? (string)$data['password'] : null,
            isset($data['phone']) ? (string)$data['phone'] : null,
            isset($data['address']) ? (string)$data['address'] : null,
            isset($data['profile_image']) ? (string)$data['profile_image'] : null,
            (string)($data['status'] ?? 'active'),
            isset($data['created_at']) ? (string)$data['created_at'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function toArray(bool $includePassword = false): array {
        $arr = [
            'id'            => $this->id,
            'role_id'       => $this->roleId,
            'full_name'     => $this->fullName,
            'email'         => $this->email,
            'phone'         => $this->phone,
            'address'       => $this->address,
            'profile_image' => $this->profileImage,
            'status'        => $this->status,
            'created_at'    => $this->createdAt,
            'updated_at'    => $this->updatedAt,
        ];
        if ($includePassword && $this->password !== null) {
            $arr['password'] = $this->password;
        }
        return $arr;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): self { $this->id = $id; return $this; }

    public function getRoleId(): int { return $this->roleId; }
    public function setRoleId(int $roleId): self { $this->roleId = $roleId; return $this; }

    public function getFullName(): string { return $this->fullName; }
    public function setFullName(string $fullName): self { $this->fullName = trim($fullName); return $this; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = strtolower(trim($email)); return $this; }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $password): self { $this->password = $password; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): self { $this->phone = ($phone !== null && trim($phone) !== '') ? trim($phone) : null; return $this; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): self { $this->address = ($address !== null && trim($address) !== '') ? trim($address) : null; return $this; }

    public function getProfileImage(): ?string { return $this->profileImage; }
    public function setProfileImage(?string $profileImage): self { $this->profileImage = ($profileImage !== null && trim($profileImage) !== '') ? trim($profileImage) : null; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = in_array($status, self::STATUSES, true) ? $status : 'active'; return $this; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function isActive(): bool { return $this->status === 'active'; }
}
