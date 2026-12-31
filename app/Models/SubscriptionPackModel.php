<?php
declare(strict_types=1);

class SubscriptionPackModel
{
    public const ICONS = ['fa-compass', 'fa-bolt', 'fa-gem', 'fa-crown', 'fa-rocket', 'fa-star', 'fa-shield-halved', 'fa-fire'];

    private int $id = 0;
    private string $code = '';
    private string $name = '';
    private string $tagline = '';
    private int $tierRank = 1;
    private float $priceMonthly = 0.0;
    private float $cashbackPercent = 0.0;
    private int $rideDiscount = 0;
    private int $hotelDiscount = 0;
    private int $pointsMultiplier = 1;
    private int $maxCards = 2;
    private float $topupLimit = 200.0;
    private float $dailyLimit = 1000.0;
    private string $perks = '';
    private string $accent = '#1667e8';
    private string $icon = 'fa-star';
    private bool $featured = false;
    private bool $active = true;
    private int $subscriberCount = 0;

    public function getId(): int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getName(): string { return $this->name; }
    public function getTagline(): string { return $this->tagline; }
    public function getTierRank(): int { return $this->tierRank; }
    public function getPriceMonthly(): float { return $this->priceMonthly; }
    public function getCashbackPercent(): float { return $this->cashbackPercent; }
    public function getRideDiscount(): int { return $this->rideDiscount; }
    public function getHotelDiscount(): int { return $this->hotelDiscount; }
    public function getPointsMultiplier(): int { return $this->pointsMultiplier; }
    public function getMaxCards(): int { return $this->maxCards; }
    public function getTopupLimit(): float { return $this->topupLimit; }
    public function getDailyLimit(): float { return $this->dailyLimit; }
    public function getPerks(): string { return $this->perks; }
    public function getAccent(): string { return $this->accent; }
    public function getIcon(): string { return $this->icon; }
    public function isFeatured(): bool { return $this->featured; }
    public function isActive(): bool { return $this->active; }
    public function getSubscriberCount(): int { return $this->subscriberCount; }

    public function setId(int $v): void { $this->id = $v; }
    public function setCode(string $v): void { $this->code = $v; }
    public function setName(string $v): void { $this->name = $v; }
    public function setTagline(string $v): void { $this->tagline = $v; }
    public function setTierRank(int $v): void { $this->tierRank = $v; }
    public function setPriceMonthly(float $v): void { $this->priceMonthly = $v; }
    public function setCashbackPercent(float $v): void { $this->cashbackPercent = $v; }
    public function setRideDiscount(int $v): void { $this->rideDiscount = $v; }
    public function setHotelDiscount(int $v): void { $this->hotelDiscount = $v; }
    public function setPointsMultiplier(int $v): void { $this->pointsMultiplier = $v; }
    public function setMaxCards(int $v): void { $this->maxCards = $v; }
    public function setTopupLimit(float $v): void { $this->topupLimit = $v; }
    public function setDailyLimit(float $v): void { $this->dailyLimit = $v; }
    public function setPerks(string $v): void { $this->perks = $v; }
    public function setAccent(string $v): void { $this->accent = $v; }
    public function setIcon(string $v): void { $this->icon = $v; }
    public function setFeatured(bool $v): void { $this->featured = $v; }
    public function setActive(bool $v): void { $this->active = $v; }
    public function setSubscriberCount(int $v): void { $this->subscriberCount = $v; }

    public function isFree(): bool { return $this->priceMonthly <= 0.0; }

    public function perkLines(): array
    {
        $lines = preg_split('/\R/', $this->perks) ?: [];
        return array_values(array_filter(array_map('trim', $lines), static fn(string $l): bool => $l !== ''));
    }

    public function benefitLines(): array
    {
        $lines = [];
        if ($this->rideDiscount > 0) {
            $lines[] = $this->rideDiscount . '% off taxis and private cars';
        }
        if ($this->hotelDiscount > 0) {
            $lines[] = $this->hotelDiscount . '% off hotels and experiences';
        }
        if ($this->cashbackPercent > 0) {
            $lines[] = rtrim(rtrim(number_format($this->cashbackPercent, 1, '.', ''), '0'), '.') . '% cashback in your wallet';
        }
        $lines[] = $this->pointsMultiplier . '× City Points on every payment';
        $lines[] = 'Up to ' . $this->maxCards . ' saved cards';
        $lines[] = 'Wallet top-ups up to ' . number_format($this->topupLimit, 0, '.', ' ') . ' TND';
        $lines[] = 'Daily spending limit ' . number_format($this->dailyLimit, 0, '.', ' ') . ' TND';
        return $lines;
    }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->setId((int) ($row['id'] ?? 0));
        $p->setCode((string) ($row['code'] ?? ''));
        $p->setName((string) ($row['name'] ?? ''));
        $p->setTagline((string) ($row['tagline'] ?? ''));
        $p->setTierRank((int) ($row['tier_rank'] ?? 1));
        $p->setPriceMonthly((float) ($row['price_monthly'] ?? 0));
        $p->setCashbackPercent((float) ($row['cashback_percent'] ?? 0));
        $p->setRideDiscount((int) ($row['ride_discount_percent'] ?? 0));
        $p->setHotelDiscount((int) ($row['hotel_discount_percent'] ?? 0));
        $p->setPointsMultiplier((int) ($row['points_multiplier'] ?? 1));
        $p->setMaxCards((int) ($row['max_cards'] ?? 2));
        $p->setTopupLimit((float) ($row['topup_limit'] ?? 200));
        $p->setDailyLimit((float) ($row['daily_limit'] ?? 1000));
        $p->setPerks((string) ($row['perks'] ?? ''));
        $p->setAccent((string) ($row['accent'] ?? '#1667e8'));
        $p->setIcon((string) ($row['icon'] ?? 'fa-star'));
        $p->setFeatured((bool) ($row['is_featured'] ?? false));
        $p->setActive((bool) ($row['is_active'] ?? true));
        $p->setSubscriberCount((int) ($row['subscriber_count'] ?? 0));
        return $p;
    }
}
