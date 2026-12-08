<?php
declare(strict_types=1);

class WalletModel
{
    private int $id = 0;
    private int $userId = 0;
    private float $balance = 0.0;
    private int $points = 0;

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getBalance(): float { return $this->balance; }
    public function getPoints(): int { return $this->points; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setBalance(float $v): void { $this->balance = $v; }
    public function setPoints(int $v): void { $this->points = $v; }

    public function canCover(float $amount): bool
    {
        return $this->balance + 0.0005 >= $amount;
    }

    public static function fromArray(array $row): self
    {
        $w = new self();
        $w->setId((int) ($row['id'] ?? 0));
        $w->setUserId((int) ($row['user_id'] ?? 0));
        $w->setBalance((float) ($row['balance'] ?? 0));
        $w->setPoints((int) ($row['points'] ?? 0));
        return $w;
    }
}
