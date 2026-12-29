<?php
declare(strict_types=1);

/**
 * Entity class representing the `roles` database table.
 */
final class Role {
    private ?int $id;
    private string $name;
    private string $description;

    public function __construct(
        ?int $id = null,
        string $name = '',
        string $description = ''
    ) {
        $this->id = $id;
        $this->name = trim($name);
        $this->description = trim($description);
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (string)($data['name'] ?? ''),
            (string)($data['description'] ?? '')
        );
    }

    public function toArray(): array {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): self { $this->id = $id; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = trim($name); return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): self { $this->description = trim($description); return $this; }
}
