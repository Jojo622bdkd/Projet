<?php
declare(strict_types=1);

/**
 * Entity class representing the `pantry_recipe_ideas` database table.
 */
final class PantryRecipeIdea {
    private ?int $id;
    private int $inventoryItemId;
    private int $recipeId;
    private string $suggestionReason;
    private ?string $createdAt;

    public function __construct(
        ?int $id = null,
        int $inventoryItemId = 0,
        int $recipeId = 0,
        string $suggestionReason = '',
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->inventoryItemId = $inventoryItemId;
        $this->recipeId = $recipeId;
        $this->suggestionReason = trim($suggestionReason);
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['inventory_item_id'] ?? 0),
            (int)($data['recipe_id'] ?? 0),
            (string)($data['suggestion_reason'] ?? ''),
            isset($data['created_at']) ? (string)$data['created_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'                => $this->id,
            'inventory_item_id' => $this->inventoryItemId,
            'recipe_id'         => $this->recipeId,
            'suggestion_reason' => $this->suggestionReason,
            'created_at'        => $this->createdAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getInventoryItemId(): int { return $this->inventoryItemId; }
    public function getRecipeId(): int { return $this->recipeId; }
    public function getSuggestionReason(): string { return $this->suggestionReason; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
