<?php
declare(strict_types=1);

/**
 * Entity class representing the `recipe_ingredients` database table.
 */
final class RecipeIngredient {
    private ?int $id;
    private int $recipeId;
    private string $ingredientName;
    private float $quantity;
    private string $unit;
    private ?string $createdAt;

    public function __construct(
        ?int $id = null,
        int $recipeId = 0,
        string $ingredientName = '',
        float $quantity = 0.0,
        string $unit = 'g',
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->recipeId = $recipeId;
        $this->ingredientName = trim($ingredientName);
        $this->quantity = max(0.0, $quantity);
        $this->unit = trim($unit) !== '' ? trim($unit) : 'g';
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['recipe_id'] ?? 0),
            (string)($data['ingredient_name'] ?? $data['name'] ?? ''),
            (float)($data['quantity'] ?? 0),
            (string)($data['unit'] ?? 'g'),
            isset($data['created_at']) ? (string)$data['created_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'              => $this->id,
            'recipe_id'       => $this->recipeId,
            'ingredient_name' => $this->ingredientName,
            'quantity'        => $this->quantity,
            'unit'            => $this->unit,
            'created_at'      => $this->createdAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getRecipeId(): int { return $this->recipeId; }
    public function getIngredientName(): string { return $this->ingredientName; }
    public function getQuantity(): float { return $this->quantity; }
    public function getUnit(): string { return $this->unit; }
    public function getCreatedAt(): ?string { return $this->createdAt; }

    public function setIngredientName(string $name): self { $this->ingredientName = trim($name); return $this; }
    public function setQuantity(float $quantity): self { $this->quantity = max(0.0, $quantity); return $this; }
    public function setUnit(string $unit): self { $this->unit = trim($unit) !== '' ? trim($unit) : 'g'; return $this; }
}
