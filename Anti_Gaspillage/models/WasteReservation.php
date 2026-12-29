<?php
declare(strict_types=1);

/**
 * Entity class representing the `waste_reservations` database table.
 */
final class WasteReservation {
    public const STATUSES = ['pending', 'confirmed', 'picked_up', 'cancelled'];

    private ?int $id;
    private int $offerId;
    private int $userId;
    private int $quantity;
    private string $reservationStatus;
    private ?string $reservationDate;
    private ?string $createdAt;

    public function __construct(
        ?int $id = null,
        int $offerId = 0,
        int $userId = 0,
        int $quantity = 1,
        string $reservationStatus = 'confirmed',
        ?string $reservationDate = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->offerId = $offerId;
        $this->userId = $userId;
        $this->quantity = max(1, $quantity);
        $this->reservationStatus = in_array($reservationStatus, self::STATUSES, true) ? $reservationStatus : 'confirmed';
        $this->reservationDate = $reservationDate;
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self {
        return new self(
            isset($data['id']) ? (int)$data['id'] : null,
            (int)($data['offer_id'] ?? 0),
            (int)($data['user_id'] ?? 0),
            (int)($data['quantity'] ?? 1),
            (string)($data['reservation_status'] ?? 'confirmed'),
            isset($data['reservation_date']) ? (string)$data['reservation_date'] : null,
            isset($data['created_at']) ? (string)$data['created_at'] : null
        );
    }

    public function toArray(): array {
        return [
            'id'                 => $this->id,
            'offer_id'           => $this->offerId,
            'user_id'            => $this->userId,
            'quantity'           => $this->quantity,
            'reservation_status' => $this->reservationStatus,
            'reservation_date'   => $this->reservationDate,
            'created_at'         => $this->createdAt,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getOfferId(): int { return $this->offerId; }
    public function getUserId(): int { return $this->userId; }
    public function getQuantity(): int { return $this->quantity; }
    public function getReservationStatus(): string { return $this->reservationStatus; }
    public function getReservationDate(): ?string { return $this->reservationDate; }
    public function getCreatedAt(): ?string { return $this->createdAt; }

    public function canCancel(): bool {
        return $this->reservationStatus !== 'cancelled' && $this->reservationStatus !== 'picked_up';
    }
}
