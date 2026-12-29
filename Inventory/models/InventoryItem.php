<?php
declare(strict_types=1);

/**
 * Entity class representing the `inventory_items` database table.
 */
final class InventoryItem {
    public const CATEGORIES = ['vegetables', 'fruits', 'bakery', 'dairy_eggs', 'legumes', 'cereals', 'grocery', 'other'];

    private ?int $id;
    private int $userId;
    private string $name;
    private string $category;
    private float $quantity;
    private string $unit;
    private ?string $expirationDate;
    private ?string $purchaseDate;
    private ?string $notes;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $userId = 0,
        string $name = '',
        string $category = 'other',
        float $quantity = 1.0,
        string $unit = 'pcs',
        ?string $expirationDate = null,
        ?string $purchaseDate = null,
        ?string $notes = null,
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->name = trim($name);
        $this->category = trim($category);
        $this->quantity = max(0.0, $quantity);
        $this->unit = trim($unit) !== '' ? trim($unit) : 'pcs';
        $this->expirationDate = ($expirationDate !== null && trim($expirationDate) !== '') ? trim($expirationDate) : null;
        $this->purchaseDate = ($purchaseDate !== null && trim($purchaseDate) !== '') ? trim($purchaseDate) : null;
        $this->notes = ($notes !== null && trim($notes) !== '') ? trim($notes) : null;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['user_id'] ?? 0),
            (string)($data['name'] ?? ''),
            (string)($data['category'] ?? 'other'),
            (float)($data['quantity'] ?? 1.0),
            (string)($data['unit'] ?? 'pcs'),
            isset($data['expiration_date']) ? (string)$data['expiration_date'] : null,
            isset($data['purchase_date']) ? (string)$data['purchase_date'] : null,
            isset($data['notes']) ? (string)$data['notes'] : null,
            isset($data['created_at']) ? (string)$data['created_at'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'              => $this->id,
            'user_id'         => $this->userId,
            'name'            => $this->name,
            'category'        => $this->category,
            'quantity'        => $this->quantity,
            'unit'            => $this->unit,
            'expiration_date' => $this->expirationDate,
            'purchase_date'   => $this->purchaseDate,
            'notes'           => $this->notes,
            'created_at'      => $this->createdAt,
            'updated_at'      => $this->updatedAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getName(): string { return $this->name; }
    public function getCategory(): string { return $this->category; }
    public function getQuantity(): float { return $this->quantity; }
    public function getUnit(): string { return $this->unit; }
    public function getExpirationDate(): ?string { return $this->expirationDate; }
    public function getPurchaseDate(): ?string { return $this->purchaseDate; }
    public function getNotes(): ?string { return $this->notes; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function getExpiryStatus(): string {
        return self::computeExpiryStatus($this->expirationDate);
    }

    public static function computeExpiryStatus(?string $date): string {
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
