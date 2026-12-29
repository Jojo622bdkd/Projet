<?php
declare(strict_types=1);

/**
 * Entity class representing the `meal_plans` database table.
 */
final class MealPlan {
    private ?int $id;
    private int $userId;
    private string $title;
    private string $startDate;
    private string $endDate;
    private float $weeklyBudget;
    private ?string $notes;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $userId = 0,
        string $title = '',
        string $startDate = '',
        string $endDate = '',
        float $weeklyBudget = 0.0,
        ?string $notes = null,
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->title = trim($title);
        $this->startDate = trim($startDate);
        $this->endDate = trim($endDate);
        $this->weeklyBudget = max(0.0, $weeklyBudget);
        $this->notes = ($notes !== null && trim($notes) !== '') ? trim($notes) : null;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['user_id'] ?? 0),
            (string)($data['title'] ?? ''),
            (string)($data['start_date'] ?? ''),
            (string)($data['end_date'] ?? ''),
            (float)($data['weekly_budget'] ?? 0.0),
            isset($data['notes']) ? (string)$data['notes'] : null,
            isset($data['created_at']) ? (string)$data['created_at'] : null,
            isset($data['updated_at']) ? (string)$data['updated_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'            => $this->id,
            'user_id'       => $this->userId,
            'title'         => $this->title,
            'start_date'    => $this->startDate,
            'end_date'      => $this->endDate,
            'weekly_budget' => $this->weeklyBudget,
            'notes'         => $this->notes,
            'created_at'    => $this->createdAt,
            'updated_at'    => $this->updatedAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getTitle(): string { return $this->title; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getWeeklyBudget(): float { return $this->weeklyBudget; }
    public function getNotes(): ?string { return $this->notes; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
}
