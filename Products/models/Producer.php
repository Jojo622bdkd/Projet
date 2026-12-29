<?php
declare(strict_types=1);

/**
 * Entity class representing the `producers` database table.
 */
final class Producer {
    public const STATUSES = ['active', 'pending', 'inactive'];

    private ?int $id;
    private int $userId;
    private string $businessName;
    private ?string $description;
    private ?string $phone;
    private ?string $address;
    private string $city;
    private ?string $profileImage;
    private string $status;
    private ?string $createdAt;

    public function __construct(
        ?int $id = null,
        int $userId = 0,
        string $businessName = '',
        ?string $description = null,
        ?string $phone = null,
        ?string $address = null,
        string $city = 'Tunis',
        ?string $profileImage = null,
        string $status = 'active',
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->businessName = trim($businessName);
        $this->description = ($description !== null && trim($description) !== '') ? trim($description) : null;
        $this->phone = ($phone !== null && trim($phone) !== '') ? trim($phone) : null;
        $this->address = ($address !== null && trim($address) !== '') ? trim($address) : null;
        $this->city = trim($city) !== '' ? trim($city) : 'Tunis';
        $this->profileImage = ($profileImage !== null && trim($profileImage) !== '') ? trim($profileImage) : null;
        $this->status = in_array($status, self::STATUSES, true) ? $status : 'active';
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['user_id'] ?? 0),
            (string)($data['business_name'] ?? ''),
            isset($data['description']) ? (string)$data['description'] : null,
            isset($data['phone']) ? (string)$data['phone'] : null,
            isset($data['address']) ? (string)$data['address'] : null,
            (string)($data['city'] ?? 'Tunis'),
            isset($data['profile_image']) ? (string)$data['profile_image'] : null,
            (string)($data['status'] ?? 'active'),
            isset($data['created_at']) ? (string)$data['created_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'            => $this->id,
            'user_id'       => $this->userId,
            'business_name' => $this->businessName,
            'description'   => $this->description,
            'phone'         => $this->phone,
            'address'       => $this->address,
            'city'          => $this->city,
            'profile_image' => $this->profileImage,
            'status'        => $this->status,
            'created_at'    => $this->createdAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getBusinessName(): string { return $this->businessName; }
    public function getDescription(): ?string { return $this->description; }
    public function getPhone(): ?string { return $this->phone; }
    public function getAddress(): ?string { return $this->address; }
    public function getCity(): string { return $this->city; }
    public function getProfileImage(): ?string { return $this->profileImage; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }

    public function isActive(): bool { return $this->status === 'active'; }
}
