<?php
declare(strict_types=1);

/**
 * Entity class representing the `waste_offers` database table.
 */
final class WasteOffer {
    public const CATEGORIES = ['vegetables', 'fruits', 'bakery', 'dairy_eggs', 'grocery', 'other'];
    public const STATUSES = ['available', 'reserved_out', 'expired', 'inactive'];

    private ?int $id;
    private int $merchantId;
    private string $title;
    private ?string $description;
    private string $storeName;
    private string $address;
    private string $city;
    private string $category;
    private float $originalPrice;
    private float $discountedPrice;
    private int $quantityAvailable;
    private string $pickupTimeStart;
    private string $pickupTimeEnd;
    private string $pickupDate;
    private ?string $image;
    private string $status;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $merchantId = 0,
        string $title = '',
        ?string $description = null,
        string $storeName = '',
        string $address = '',
        string $city = '',
        string $category = 'other',
        float $originalPrice = 0.0,
        float $discountedPrice = 0.0,
        int $quantityAvailable = 0,
        string $pickupTimeStart = '',
        string $pickupTimeEnd = '',
        string $pickupDate = '',
        ?string $image = null,
        string $status = 'available',
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->merchantId = $merchantId;
        $this->title = trim($title);
        $this->description = ($description !== null && trim($description) !== '') ? trim($description) : null;
        $this->storeName = trim($storeName);
        $this->address = trim($address);
        $this->city = trim($city);
        $this->category = trim($category);
        $this->originalPrice = max(0.0, $originalPrice);
        $this->discountedPrice = max(0.0, $discountedPrice);
        $this->quantityAvailable = max(0, $quantityAvailable);
        $this->pickupTimeStart = trim($pickupTimeStart);
        $this->pickupTimeEnd = trim($pickupTimeEnd);
        $this->pickupDate = trim($pickupDate);
        $this->image = ($image !== null && trim($image) !== '') ? trim($image) : null;
        $this->status = in_array($status, self::STATUSES, true) ? $status : 'available';
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['merchant_id'] ?? 0),
            (string)($data['title'] ?? ''),
            isset($data['description']) ? (string)$data['description'] : null,
            (string)($data['store_name'] ?? ''),
            (string)($data['address'] ?? ''),
            (string)($data['city'] ?? ''),
            (string)($data['category'] ?? 'other'),
            (float)($data['original_price'] ?? 0.0),
            (float)($data['discounted_price'] ?? 0.0),
            (int)($data['quantity_available'] ?? 0),
            (string)($data['pickup_time_start'] ?? ''),
            (string)($data['pickup_time_end'] ?? ''),
            (string)($data['pickup_date'] ?? ''),
            isset($data['image']) ? (string)$data['image'] : null,
            (string)($data['status'] ?? 'available'),
            isset($data['created_at']) ? (string)$data['created_at'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'                 => $this->id,
            'merchant_id'        => $this->merchantId,
            'title'              => $this->title,
            'description'        => $this->description,
            'store_name'         => $this->storeName,
            'address'            => $this->address,
            'city'               => $this->city,
            'category'           => $this->category,
            'original_price'     => $this->originalPrice,
            'discounted_price'   => $this->discountedPrice,
            'quantity_available' => $this->quantityAvailable,
            'pickup_time_start'  => $this->pickupTimeStart,
            'pickup_time_end'    => $this->pickupTimeEnd,
            'pickup_date'        => $this->pickupDate,
            'image'              => $this->image,
            'status'             => $this->status,
            'created_at'         => $this->createdAt,
            'updated_at'         => $this->updatedAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getMerchantId(): int { return $this->merchantId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getStoreName(): string { return $this->storeName; }
    public function getAddress(): string { return $this->address; }
    public function getCity(): string { return $this->city; }
    public function getCategory(): string { return $this->category; }
    public function getOriginalPrice(): float { return $this->originalPrice; }
    public function getDiscountedPrice(): float { return $this->discountedPrice; }
    public function getQuantityAvailable(): int { return $this->quantityAvailable; }
    public function getPickupTimeStart(): string { return $this->pickupTimeStart; }
    public function getPickupTimeEnd(): string { return $this->pickupTimeEnd; }
    public function getPickupDate(): string { return $this->pickupDate; }
    public function getImage(): ?string { return $this->image; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function isAvailable(): bool {
        return $this->status === 'available' && $this->quantityAvailable > 0;
    }

    public function getDiscountPercent(): int {
        return self::computeDiscountPercent($this->originalPrice, $this->discountedPrice);
    }

    public static function computeDiscountPercent(float|string $orig, float|string $disc): int {
        $o = (float)$orig;
        $d = (float)$disc;
        if ($o <= 0 || $d >= $o) {
            return 0;
        }
        return (int)round((($o - $d) / $o) * 100);
    }
}
