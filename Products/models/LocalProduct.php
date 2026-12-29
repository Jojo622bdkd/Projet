<?php
declare(strict_types=1);

/**
 * Entity class representing the `local_products` database table.
 */
final class LocalProduct {
    public const CATEGORIES = ['oils', 'cereals', 'honey', 'spices', 'artisanal', 'fruits', 'vegetables', 'other'];
    public const SEASONS = ['all_year', 'spring', 'summer', 'autumn', 'winter'];
    public const STATUSES = ['available', 'low_stock', 'out_of_stock'];

    private ?int $id;
    private int $producerId;
    private string $name;
    private ?string $description;
    private string $category;
    private float $price;
    private float $quantity;
    private string $unit;
    private ?string $image;
    private bool $isSeasonal;
    private string $season;
    private ?string $harvestRegion;
    private string $availabilityStatus;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $producerId = 0,
        string $name = '',
        ?string $description = null,
        string $category = 'other',
        float $price = 0.0,
        float $quantity = 0.0,
        string $unit = 'kg',
        ?string $image = null,
        bool $isSeasonal = false,
        string $season = 'all_year',
        ?string $harvestRegion = null,
        string $availabilityStatus = 'available',
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->producerId = $producerId;
        $this->name = trim($name);
        $this->description = ($description !== null && trim($description) !== '') ? trim($description) : null;
        $this->category = trim($category);
        $this->price = max(0.0, $price);
        $this->quantity = max(0.0, $quantity);
        $this->unit = trim($unit) !== '' ? trim($unit) : 'kg';
        $this->image = ($image !== null && trim($image) !== '') ? trim($image) : null;
        $this->isSeasonal = $isSeasonal;
        $this->season = in_array($season, self::SEASONS, true) ? $season : 'all_year';
        $this->harvestRegion = ($harvestRegion !== null && trim($harvestRegion) !== '') ? trim($harvestRegion) : null;
        $this->availabilityStatus = in_array($availabilityStatus, self::STATUSES, true) ? $availabilityStatus : 'available';
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['producer_id'] ?? 0),
            (string)($data['name'] ?? ''),
            isset($data['description']) ? (string)$data['description'] : null,
            (string)($data['category'] ?? 'other'),
            (float)($data['price'] ?? 0),
            (float)($data['quantity'] ?? 0),
            (string)($data['unit'] ?? 'kg'),
            isset($data['image']) ? (string)$data['image'] : null,
            !empty($data['is_seasonal']),
            (string)($data['season'] ?? 'all_year'),
            isset($data['harvest_region']) ? (string)$data['harvest_region'] : null,
            (string)($data['availability_status'] ?? 'available'),
            isset($data['created_at']) ? (string)$data['created_at'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'                  => $this->id,
            'producer_id'         => $this->producerId,
            'name'                => $this->name,
            'description'         => $this->description,
            'category'            => $this->category,
            'price'               => $this->price,
            'quantity'            => $this->quantity,
            'unit'                => $this->unit,
            'image'               => $this->image,
            'is_seasonal'         => $this->isSeasonal ? 1 : 0,
            'season'              => $this->season,
            'harvest_region'      => $this->harvestRegion,
            'availability_status' => $this->availabilityStatus,
            'created_at'          => $this->createdAt,
            'updated_at'          => $this->updatedAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getProducerId(): int { return $this->producerId; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function getCategory(): string { return $this->category; }
    public function getPrice(): float { return $this->price; }
    public function getQuantity(): float { return $this->quantity; }
    public function getUnit(): string { return $this->unit; }
    public function getImage(): ?string { return $this->image; }
    public function isSeasonal(): bool { return $this->isSeasonal; }
    public function getSeason(): string { return $this->season; }
    public function getHarvestRegion(): ?string { return $this->harvestRegion; }
    public function getAvailabilityStatus(): string { return $this->availabilityStatus; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function isInStock(): bool {
        return $this->availabilityStatus !== 'out_of_stock' && $this->quantity > 0;
    }
}
