<?php
declare(strict_types=1);

class PaymentMethodModel
{
    public const BRANDS = [
        'visa'       => ['Visa', 'fa-cc-visa'],
        'mastercard' => ['Mastercard', 'fa-cc-mastercard'],
        'amex'       => ['American Express', 'fa-cc-amex'],
        'card'       => ['Card', 'fa-credit-card'],
    ];

    private int $id = 0;
    private int $userId = 0;
    private string $brand = 'card';
    private string $holderName = '';
    private string $last4 = '';
    private int $expMonth = 1;
    private int $expYear = 2030;
    private bool $default = false;
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getBrand(): string { return $this->brand; }
    public function getHolderName(): string { return $this->holderName; }
    public function getLast4(): string { return $this->last4; }
    public function getExpMonth(): int { return $this->expMonth; }
    public function getExpYear(): int { return $this->expYear; }
    public function isDefault(): bool { return $this->default; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setBrand(string $v): void { $this->brand = $v; }
    public function setHolderName(string $v): void { $this->holderName = $v; }
    public function setLast4(string $v): void { $this->last4 = $v; }
    public function setExpMonth(int $v): void { $this->expMonth = $v; }
    public function setExpYear(int $v): void { $this->expYear = $v; }
    public function setDefault(bool $v): void { $this->default = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }

    public function brandName(): string { return self::BRANDS[$this->brand][0] ?? 'Card'; }
    public function brandIcon(): string { return self::BRANDS[$this->brand][1] ?? 'fa-credit-card'; }
    public function label(): string { return $this->brandName() . ' •••• ' . $this->last4; }
    public function expiryLabel(): string { return sprintf('%02d/%02d', $this->expMonth, $this->expYear % 100); }

    public function isExpired(): bool
    {
        return $this->expYear < (int) date('Y') || ($this->expYear === (int) date('Y') && $this->expMonth < (int) date('n'));
    }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setUserId((int) ($row['user_id'] ?? 0));
        $m->setBrand((string) ($row['brand'] ?? 'card'));
        $m->setHolderName((string) ($row['holder_name'] ?? ''));
        $m->setLast4((string) ($row['last4'] ?? ''));
        $m->setExpMonth((int) ($row['exp_month'] ?? 1));
        $m->setExpYear((int) ($row['exp_year'] ?? 2030));
        $m->setDefault((bool) ($row['is_default'] ?? false));
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $m;
    }
}
