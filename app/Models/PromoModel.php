<?php
declare(strict_types=1);

class PromoModel
{
    public const TYPES = ['percent' => 'Percentage', 'fixed' => 'Fixed amount'];
    public const SCOPES = [
        'all'          => 'Everything except top-ups',
        'subscription' => 'Premium packs',
        'rides'        => 'Taxis and private cars',
        'stays'        => 'Hotels and experiences',
    ];

    private int $id = 0;
    private string $code = '';
    private string $label = '';
    private string $discountType = 'percent';
    private float $value = 0.0;
    private float $minAmount = 0.0;
    private int $maxUses = 0;
    private string $appliesTo = 'all';
    private ?string $startsAt = null;
    private ?string $endsAt = null;
    private bool $active = true;
    private int $usedCount = 0;

    public function getId(): int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getLabel(): string { return $this->label; }
    public function getDiscountType(): string { return $this->discountType; }
    public function getValue(): float { return $this->value; }
    public function getMinAmount(): float { return $this->minAmount; }
    public function getMaxUses(): int { return $this->maxUses; }
    public function getAppliesTo(): string { return $this->appliesTo; }
    public function getStartsAt(): ?string { return $this->startsAt; }
    public function getEndsAt(): ?string { return $this->endsAt; }
    public function isActive(): bool { return $this->active; }
    public function getUsedCount(): int { return $this->usedCount; }

    public function setId(int $v): void { $this->id = $v; }
    public function setCode(string $v): void { $this->code = $v; }
    public function setLabel(string $v): void { $this->label = $v; }
    public function setDiscountType(string $v): void { $this->discountType = $v; }
    public function setValue(float $v): void { $this->value = $v; }
    public function setMinAmount(float $v): void { $this->minAmount = $v; }
    public function setMaxUses(int $v): void { $this->maxUses = $v; }
    public function setAppliesTo(string $v): void { $this->appliesTo = $v; }
    public function setStartsAt(?string $v): void { $this->startsAt = $v; }
    public function setEndsAt(?string $v): void { $this->endsAt = $v; }
    public function setActive(bool $v): void { $this->active = $v; }
    public function setUsedCount(int $v): void { $this->usedCount = $v; }

    public function valueLabel(): string
    {
        $n = rtrim(rtrim(number_format($this->value, 3, '.', ''), '0'), '.');
        return $this->discountType === 'percent' ? $n . '%' : $n . ' TND';
    }

    public function scopeLabel(): string { return self::SCOPES[$this->appliesTo] ?? $this->appliesTo; }

    public function state(): string
    {
        $now = date('Y-m-d H:i:s');
        if (!$this->active) {
            return 'archived';
        }
        if ($this->startsAt !== null && $this->startsAt > $now) {
            return 'scheduled';
        }
        if ($this->endsAt !== null && $this->endsAt <= $now) {
            return 'expired';
        }
        if ($this->maxUses > 0 && $this->usedCount >= $this->maxUses) {
            return 'exhausted';
        }
        return 'live';
    }

    public function appliesToPurpose(string $purpose): bool
    {
        return match ($this->appliesTo) {
            'all'          => $purpose !== 'topup',
            'subscription' => $purpose === 'subscription',
            'rides'        => in_array($purpose, ['taxi', 'private_car'], true),
            'stays'        => in_array($purpose, ['hotel', 'experience'], true),
            default        => false,
        };
    }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setCode((string) ($row['code'] ?? ''));
        $m->setLabel((string) ($row['label'] ?? ''));
        $m->setDiscountType((string) ($row['discount_type'] ?? 'percent'));
        $m->setValue((float) ($row['value'] ?? 0));
        $m->setMinAmount((float) ($row['min_amount'] ?? 0));
        $m->setMaxUses((int) ($row['max_uses'] ?? 0));
        $m->setAppliesTo((string) ($row['applies_to'] ?? 'all'));
        $m->setStartsAt(isset($row['starts_at']) && $row['starts_at'] !== '' ? (string) $row['starts_at'] : null);
        $m->setEndsAt(isset($row['ends_at']) && $row['ends_at'] !== '' ? (string) $row['ends_at'] : null);
        $m->setActive((bool) ($row['is_active'] ?? true));
        $m->setUsedCount((int) ($row['used_count'] ?? 0));
        return $m;
    }
}
