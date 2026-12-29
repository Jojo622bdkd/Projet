<?php
declare(strict_types=1);

/**
 * Entity class representing the `recipes` database table.
 */
final class Recipe {
    public const CATEGORIES = ['traditional', 'salad', 'soup', 'breakfast', 'dinner', 'dessert'];
    public const DIFFICULTIES = ['easy', 'medium', 'hard'];
    public const STATUSES = ['published', 'draft', 'archived'];

    private ?int $id;
    private int $userId;
    private string $title;
    private string $description;
    private string $category;
    private int $preparationTime;
    private int $cookingTime;
    private string $difficulty;
    private int $servings;
    private string $instructions;
    private ?string $ingredientsData;
    private ?string $nutritionalInformation;
    private ?string $allergens;
    private ?string $image;
    private string $status;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $userId = 0,
        string $title = '',
        string $description = '',
        string $category = 'traditional',
        int $preparationTime = 0,
        int $cookingTime = 0,
        string $difficulty = 'easy',
        int $servings = 4,
        string $instructions = '',
        ?string $ingredientsData = null,
        ?string $nutritionalInformation = null,
        ?string $allergens = null,
        ?string $image = null,
        string $status = 'published',
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->title = trim($title);
        $this->description = trim($description);
        $this->category = trim($category);
        $this->preparationTime = max(0, $preparationTime);
        $this->cookingTime = max(0, $cookingTime);
        $this->difficulty = in_array($difficulty, self::DIFFICULTIES, true) ? $difficulty : 'easy';
        $this->servings = max(1, $servings);
        $this->instructions = trim($instructions);
        $this->ingredientsData = ($ingredientsData !== null && trim($ingredientsData) !== '') ? trim($ingredientsData) : null;
        $this->nutritionalInformation = ($nutritionalInformation !== null && trim($nutritionalInformation) !== '') ? trim($nutritionalInformation) : null;
        $this->allergens = ($allergens !== null && trim($allergens) !== '') ? trim($allergens) : null;
        $this->image = ($image !== null && trim($image) !== '') ? trim($image) : null;
        $this->status = in_array($status, self::STATUSES, true) ? $status : 'published';
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['user_id'] ?? 0),
            (string)($data['title'] ?? ''),
            (string)($data['description'] ?? ''),
            (string)($data['category'] ?? 'traditional'),
            (int)($data['preparation_time'] ?? 0),
            (int)($data['cooking_time'] ?? 0),
            (string)($data['difficulty'] ?? 'easy'),
            (int)($data['servings'] ?? 4),
            (string)($data['instructions'] ?? ''),
            isset($data['ingredients_data']) ? (string)$data['ingredients_data'] : null,
            isset($data['nutritional_information']) ? (string)$data['nutritional_information'] : null,
            isset($data['allergens']) ? (string)$data['allergens'] : null,
            isset($data['image']) ? (string)$data['image'] : null,
            (string)($data['status'] ?? 'published'),
            isset($data['created_at']) ? (string)$data['created_at'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'                      => $this->id,
            'user_id'                 => $this->userId,
            'title'                   => $this->title,
            'description'             => $this->description,
            'category'                => $this->category,
            'preparation_time'        => $this->preparationTime,
            'cooking_time'            => $this->cookingTime,
            'difficulty'              => $this->difficulty,
            'servings'                => $this->servings,
            'instructions'            => $this->instructions,
            'ingredients_data'        => $this->ingredientsData,
            'nutritional_information' => $this->nutritionalInformation,
            'allergens'               => $this->allergens,
            'image'                   => $this->image,
            'status'                  => $this->status,
            'created_at'              => $this->createdAt,
            'updated_at'              => $this->updatedAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getCategory(): string { return $this->category; }
    public function getPreparationTime(): int { return $this->preparationTime; }
    public function getCookingTime(): int { return $this->cookingTime; }
    public function getDifficulty(): string { return $this->difficulty; }
    public function getServings(): int { return $this->servings; }
    public function getInstructions(): string { return $this->instructions; }
    public function getIngredientsData(): ?string { return $this->ingredientsData; }
    public function getNutritionalInformation(): ?string { return $this->nutritionalInformation; }
    public function getAllergens(): ?string { return $this->allergens; }
    public function getImage(): ?string { return $this->image; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    public function getTotalTime(): int {
        return $this->preparationTime + $this->cookingTime;
    }

    public function isPublished(): bool {
        return $this->status === 'published';
    }
}
