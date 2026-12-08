<?php
declare(strict_types=1);

class UserSubscriptionModel
{
    public const STATUSES = ['active', 'cancelled', 'expired'];

    private int $id = 0;
    private int $userId = 0;
    private int $packId = 0;
    private int $durationMonths = 1;
    private float $pricePaid = 0.0;
    private string $status = 'active';
    private bool $autoRenew = true;
    private string $startsAt = '';
    private string $endsAt = '';
    private string $createdAt = '';
    private string $username = '';
    private string $email = '';
    private string $packName = '';
    private string $packCode = '';
    private string $packAccent = '#1667e8';
    private string $packIcon = 'fa-star';
    private int $packRank = 1;
    private int $secsLeft = 0;
    private int $secsTotal = 1;

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getPackId(): int { return $this->packId; }
    public function getDurationMonths(): int { return $this->durationMonths; }
    public function getPricePaid(): float { return $this->pricePaid; }
    public function getStatus(): string { return $this->status; }
    public function isAutoRenew(): bool { return $this->autoRenew; }
    public function getStartsAt(): string { return $this->startsAt; }
    public function getEndsAt(): string { return $this->endsAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPackName(): string { return $this->packName; }
    public function getPackCode(): string { return $this->packCode; }
    public function getPackAccent(): string { return $this->packAccent; }
    public function getPackIcon(): string { return $this->packIcon; }
    public function getPackRank(): int { return $this->packRank; }
    public function getSecsLeft(): int { return $this->secsLeft; }
    public function getSecsTotal(): int { return $this->secsTotal; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setPackId(int $v): void { $this->packId = $v; }
    public function setDurationMonths(int $v): void { $this->durationMonths = $v; }
    public function setPricePaid(float $v): void { $this->pricePaid = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setAutoRenew(bool $v): void { $this->autoRenew = $v; }
    public function setStartsAt(string $v): void { $this->startsAt = $v; }
    public function setEndsAt(string $v): void { $this->endsAt = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setUsername(string $v): void { $this->username = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setPackName(string $v): void { $this->packName = $v; }
    public function setPackCode(string $v): void { $this->packCode = $v; }
    public function setPackAccent(string $v): void { $this->packAccent = $v; }
    public function setPackIcon(string $v): void { $this->packIcon = $v; }
    public function setPackRank(int $v): void { $this->packRank = $v; }
    public function setSecsLeft(int $v): void { $this->secsLeft = $v; }
    public function setSecsTotal(int $v): void { $this->secsTotal = $v; }

    public function isLive(): bool
    {
        return $this->status !== 'expired' && $this->secsLeft > 0;
    }

    public function effectiveStatus(): string
    {
        return ($this->status !== 'expired' && $this->secsLeft <= 0) ? 'expired' : $this->status;
    }

    public function daysLeft(): int
    {
        return max(0, (int) ceil($this->secsLeft / 86400));
    }

    public function progressPercent(): int
    {
        $total = max(1, $this->secsTotal);
        return (int) round(100 - min(100, (max(0, $this->secsLeft) / $total) * 100));
    }

    public static function fromArray(array $row): self
    {
        $s = new self();
        $s->setId((int) ($row['id'] ?? 0));
        $s->setUserId((int) ($row['user_id'] ?? 0));
        $s->setPackId((int) ($row['pack_id'] ?? 0));
        $s->setDurationMonths((int) ($row['duration_months'] ?? 1));
        $s->setPricePaid((float) ($row['price_paid'] ?? 0));
        $s->setStatus((string) ($row['status'] ?? 'active'));
        $s->setAutoRenew((bool) ($row['auto_renew'] ?? true));
        $s->setStartsAt((string) ($row['starts_at'] ?? ''));
        $s->setEndsAt((string) ($row['ends_at'] ?? ''));
        $s->setCreatedAt((string) ($row['created_at'] ?? ''));
        $s->setUsername((string) ($row['username'] ?? ''));
        $s->setEmail((string) ($row['email'] ?? ''));
        $s->setPackName((string) ($row['pack_name'] ?? ''));
        $s->setPackCode((string) ($row['pack_code'] ?? ''));
        $s->setPackAccent((string) ($row['pack_accent'] ?? '#1667e8'));
        $s->setPackIcon((string) ($row['pack_icon'] ?? 'fa-star'));
        $s->setPackRank((int) ($row['pack_rank'] ?? 1));
        $s->setSecsLeft((int) ($row['secs_left'] ?? 0));
        $s->setSecsTotal((int) ($row['secs_total'] ?? 1));
        return $s;
    }
}
