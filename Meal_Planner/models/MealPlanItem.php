<?php
declare(strict_types=1);

/**
 * Entity class representing the `meal_plan_items` database table.
 */
final class MealPlanItem {
    public const MEAL_TYPES = ['breakfast', 'lunch', 'dinner'];

    private ?int $id;
    private int $mealPlanId;
    private int $recipeId;
    private string $mealDate;
    private string $mealType;
    private int $servings;
    private ?string $createdAt;

    public function __construct(
        ?int $id = null,
        int $mealPlanId = 0,
        int $recipeId = 0,
        string $mealDate = '',
        string $mealType = 'lunch',
        int $servings = 2,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->mealPlanId = $mealPlanId;
        $this->recipeId = $recipeId;
        $this->mealDate = trim($mealDate);
        $this->mealType = in_array($mealType, self::MEAL_TYPES, true) ? $mealType : 'lunch';
        $this->servings = max(1, $servings);
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['meal_plan_id'] ?? 0),
            (int)($data['recipe_id'] ?? 0),
            (string)($data['meal_date'] ?? ''),
            (string)($data['meal_type'] ?? 'lunch'),
            (int)($data['servings'] ?? 2),
            isset($data['created_at']) ? (string)$data['created_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'           => $this->id,
            'meal_plan_id' => $this->mealPlanId,
            'recipe_id'    => $this->recipeId,
            'meal_date'    => $this->mealDate,
            'meal_type'    => $this->mealType,
            'servings'     => $this->servings,
            'created_at'   => $this->createdAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getMealPlanId(): int { return $this->mealPlanId; }
    public function getRecipeId(): int { return $this->recipeId; }
    public function getMealDate(): string { return $this->mealDate; }
    public function getMealType(): string { return $this->mealType; }
    public function getServings(): int { return $this->servings; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
