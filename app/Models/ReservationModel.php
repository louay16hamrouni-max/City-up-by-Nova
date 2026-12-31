<?php
declare(strict_types=1);

class ReservationModel
{
    public const STATUSES = ['confirmed', 'waitlisted', 'cancelled', 'checked_in', 'no_show'];
    public const ACTIVE = ['confirmed', 'checked_in'];
    public const LABELS = ['confirmed' => 'Confirmed', 'waitlisted' => 'Waiting list', 'cancelled' => 'Cancelled', 'checked_in' => 'Checked in', 'no_show' => 'No-show'];

    private int $id = 0;
    private string $code = '';
    private int $userId = 0;
    private int $activityId = 0;
    private int $seats = 1;
    private float $totalPrice = 0.0;
    private string $status = 'confirmed';
    private string $note = '';
    private string $createdAt = '';
    private ?string $cancelledAt = null;
    private ?string $checkedInAt = null;
    private string $username = '';
    private string $email = '';
    private string $activityTitle = '';
    private string $activityStart = '';
    private string $activityEnd = '';
    private int $eventId = 0;
    private string $eventTitle = '';
    private string $venue = '';
    private string $category = 'culture';
    private int $queuePosition = 0;

    public function getId(): int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getUserId(): int { return $this->userId; }
    public function getActivityId(): int { return $this->activityId; }
    public function getSeats(): int { return $this->seats; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getStatus(): string { return $this->status; }
    public function getStatusLabel(): string { return self::LABELS[$this->status] ?? $this->status; }
    public function getNote(): string { return $this->note; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getCancelledAt(): ?string { return $this->cancelledAt; }
    public function getCheckedInAt(): ?string { return $this->checkedInAt; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getActivityTitle(): string { return $this->activityTitle; }
    public function getActivityStart(): string { return $this->activityStart; }
    public function getActivityEnd(): string { return $this->activityEnd; }
    public function getEventId(): int { return $this->eventId; }
    public function getEventTitle(): string { return $this->eventTitle; }
    public function getVenue(): string { return $this->venue; }
    public function getCategory(): string { return $this->category; }
    public function getQueuePosition(): int { return $this->queuePosition; }
    public function isActive(): bool { return in_array($this->status, self::ACTIVE, true); }
    public function isUpcoming(): bool { return strtotime($this->activityStart) > time(); }
    public function canCancel(int $deadlineHours): bool
    {
        return in_array($this->status, ['confirmed', 'waitlisted'], true)
            && strtotime($this->activityStart) - time() > $deadlineHours * 3600;
    }

    public function setId(int $v): void { $this->id = $v; }
    public function setCode(string $v): void { $this->code = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setActivityId(int $v): void { $this->activityId = $v; }
    public function setSeats(int $v): void { $this->seats = $v; }
    public function setTotalPrice(float $v): void { $this->totalPrice = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setNote(string $v): void { $this->note = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setCancelledAt(?string $v): void { $this->cancelledAt = $v; }
    public function setCheckedInAt(?string $v): void { $this->checkedInAt = $v; }
    public function setQueuePosition(int $v): void { $this->queuePosition = $v; }

    public static function fromArray(array $r): self
    {
        $m = new self();
        $m->setId((int) ($r['id'] ?? 0));
        $m->setCode((string) ($r['code'] ?? ''));
        $m->setUserId((int) ($r['user_id'] ?? 0));
        $m->setActivityId((int) ($r['activity_id'] ?? 0));
        $m->setSeats((int) ($r['seats'] ?? 1));
        $m->setTotalPrice((float) ($r['total_price'] ?? 0));
        $m->setStatus((string) ($r['status'] ?? 'confirmed'));
        $m->setNote((string) ($r['note'] ?? ''));
        $m->setCreatedAt((string) ($r['created_at'] ?? ''));
        $m->setCancelledAt($r['cancelled_at'] ?? null);
        $m->setCheckedInAt($r['checked_in_at'] ?? null);
        $m->setQueuePosition((int) ($r['queue_pos'] ?? 0));
        $m->username = (string) ($r['username'] ?? '');
        $m->email = (string) ($r['email'] ?? '');
        $m->activityTitle = (string) ($r['activity_title'] ?? '');
        $m->activityStart = (string) ($r['activity_start'] ?? '');
        $m->activityEnd = (string) ($r['activity_end'] ?? '');
        $m->eventId = (int) ($r['event_id'] ?? 0);
        $m->eventTitle = (string) ($r['event_title'] ?? '');
        $m->venue = (string) ($r['venue'] ?? '');
        $m->category = (string) ($r['category'] ?? 'culture');
        return $m;
    }
}
