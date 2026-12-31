<?php
declare(strict_types=1);

class ActivityModel
{
    public const STATUSES = ['open', 'closed', 'cancelled'];

    private int $id = 0;
    private int $eventId = 0;
    private string $title = '';
    private string $description = '';
    private string $startsAt = '';
    private string $endsAt = '';
    private int $capacity = 20;
    private float $price = 0.0;
    private int $maxPerBooking = 4;
    private string $status = 'open';
    private int $booked = 0;
    private int $waiting = 0;
    private string $eventTitle = '';
    private ?int $myReservationId = null;
    private ?string $myStatus = null;

    public function getId(): int { return $this->id; }
    public function getEventId(): int { return $this->eventId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getStartsAt(): string { return $this->startsAt; }
    public function getEndsAt(): string { return $this->endsAt; }
    public function getCapacity(): int { return $this->capacity; }
    public function getPrice(): float { return $this->price; }
    public function getMaxPerBooking(): int { return $this->maxPerBooking; }
    public function getStatus(): string { return $this->status; }
    public function getBooked(): int { return $this->booked; }
    public function getWaiting(): int { return $this->waiting; }
    public function getEventTitle(): string { return $this->eventTitle; }
    public function getMyReservationId(): ?int { return $this->myReservationId; }
    public function getMyStatus(): ?string { return $this->myStatus; }
    public function getSeatsLeft(): int { return max(0, $this->capacity - $this->booked); }
    public function isFull(): bool { return $this->getSeatsLeft() === 0; }
    public function isPast(): bool { return strtotime($this->startsAt) <= time(); }
    public function isFree(): bool { return $this->price <= 0; }
    public function getFillRate(): int { return $this->capacity > 0 ? (int) min(100, round($this->booked * 100 / $this->capacity)) : 0; }
    public function isBookable(): bool { return $this->status === 'open' && !$this->isPast(); }

    public function setId(int $v): void { $this->id = $v; }
    public function setEventId(int $v): void { $this->eventId = $v; }
    public function setTitle(string $v): void { $this->title = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setStartsAt(string $v): void { $this->startsAt = $v; }
    public function setEndsAt(string $v): void { $this->endsAt = $v; }
    public function setCapacity(int $v): void { $this->capacity = $v; }
    public function setPrice(float $v): void { $this->price = $v; }
    public function setMaxPerBooking(int $v): void { $this->maxPerBooking = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setBooked(int $v): void { $this->booked = $v; }
    public function setWaiting(int $v): void { $this->waiting = $v; }
    public function setEventTitle(string $v): void { $this->eventTitle = $v; }
    public function setMyReservation(?int $id, ?string $status): void { $this->myReservationId = $id; $this->myStatus = $status; }

    public static function fromArray(array $r): self
    {
        $a = new self();
        $a->setId((int) ($r['id'] ?? 0));
        $a->setEventId((int) ($r['event_id'] ?? 0));
        $a->setTitle((string) ($r['title'] ?? ''));
        $a->setDescription((string) ($r['description'] ?? ''));
        $a->setStartsAt((string) ($r['starts_at'] ?? ''));
        $a->setEndsAt((string) ($r['ends_at'] ?? ''));
        $a->setCapacity((int) ($r['capacity'] ?? 20));
        $a->setPrice((float) ($r['price'] ?? 0));
        $a->setMaxPerBooking((int) ($r['max_per_booking'] ?? 4));
        $a->setStatus((string) ($r['status'] ?? 'open'));
        $a->setBooked((int) ($r['booked'] ?? 0));
        $a->setWaiting((int) ($r['waiting'] ?? 0));
        $a->setEventTitle((string) ($r['event_title'] ?? ''));
        $a->setMyReservation(isset($r['my_id']) ? (int) $r['my_id'] : null, $r['my_status'] ?? null);
        return $a;
    }
}
