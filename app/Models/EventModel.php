<?php
declare(strict_types=1);

class EventModel
{
    public const CATEGORIES = [
        'festival' => ['Festival', 'fa-champagne-glasses', '#7c3aed', '#c026d3'],
        'music'    => ['Music', 'fa-music', '#2563eb', '#06b6d4'],
        'workshop' => ['Workshop', 'fa-hammer', '#d97706', '#f59e0b'],
        'sport'    => ['Sport', 'fa-person-running', '#059669', '#34d399'],
        'culture'  => ['Culture', 'fa-landmark', '#be123c', '#fb7185'],
        'food'     => ['Food', 'fa-utensils', '#ea580c', '#fb923c'],
        'tour'     => ['City tour', 'fa-map-location-dot', '#0f766e', '#2dd4bf'],
        'family'   => ['Family', 'fa-children', '#4f46e5', '#818cf8'],
    ];
    public const STATUSES = ['draft', 'published', 'cancelled'];

    private int $id = 0;
    private string $title = '';
    private string $category = 'culture';
    private string $description = '';
    private string $venue = '';
    private string $city = 'Tunis';
    private string $address = '';
    private ?float $latitude = null;
    private ?float $longitude = null;
    private string $startsAt = '';
    private string $endsAt = '';
    private ?string $coverImage = null;
    private string $status = 'published';
    private bool $featured = false;
    private int $activityCount = 0;
    private int $seatsLeft = 0;
    private int $capacity = 0;
    private ?float $minPrice = null;
    private int $booked = 0;
    private bool $saved = false;

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getCategory(): string { return $this->category; }
    public function getCategoryLabel(): string { return self::CATEGORIES[$this->category][0] ?? $this->category; }
    public function getCategoryIcon(): string { return self::CATEGORIES[$this->category][1] ?? 'fa-calendar'; }
    public function getGradient(): string { $c = self::CATEGORIES[$this->category] ?? self::CATEGORIES['culture']; return 'linear-gradient(135deg,' . $c[2] . ',' . $c[3] . ')'; }
    public function getDescription(): string { return $this->description; }
    public function getVenue(): string { return $this->venue; }
    public function getCity(): string { return $this->city; }
    public function getAddress(): string { return $this->address !== '' ? $this->address : trim($this->venue . ', ' . $this->city, ', '); }
    public function getLatitude(): ?float { return $this->latitude; }
    public function getLongitude(): ?float { return $this->longitude; }
    public function getStartsAt(): string { return $this->startsAt; }
    public function getEndsAt(): string { return $this->endsAt; }
    public function getCoverImage(): ?string { return $this->coverImage; }
    public function getStatus(): string { return $this->status; }
    public function isFeatured(): bool { return $this->featured; }
    public function getActivityCount(): int { return $this->activityCount; }
    public function getSeatsLeft(): int { return $this->seatsLeft; }
    public function getCapacity(): int { return $this->capacity; }
    public function getMinPrice(): ?float { return $this->minPrice; }
    public function getBooked(): int { return $this->booked; }
    public function isSaved(): bool { return $this->saved; }
    public function isPast(): bool { return strtotime($this->endsAt) < time(); }
    public function isLive(): bool { return strtotime($this->startsAt) <= time() && !$this->isPast(); }
    public function getFillRate(): int { return $this->capacity > 0 ? (int) round($this->booked * 100 / $this->capacity) : 0; }

    public function setId(int $v): void { $this->id = $v; }
    public function setTitle(string $v): void { $this->title = $v; }
    public function setCategory(string $v): void { $this->category = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setVenue(string $v): void { $this->venue = $v; }
    public function setCity(string $v): void { $this->city = $v; }
    public function setAddress(string $v): void { $this->address = $v; }
    public function setLatitude(?float $v): void { $this->latitude = $v; }
    public function setLongitude(?float $v): void { $this->longitude = $v; }
    public function setStartsAt(string $v): void { $this->startsAt = $v; }
    public function setEndsAt(string $v): void { $this->endsAt = $v; }
    public function setCoverImage(?string $v): void { $this->coverImage = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setFeatured(bool $v): void { $this->featured = $v; }
    public function setActivityCount(int $v): void { $this->activityCount = $v; }
    public function setSeatsLeft(int $v): void { $this->seatsLeft = max(0, $v); }
    public function setCapacity(int $v): void { $this->capacity = $v; }
    public function setMinPrice(?float $v): void { $this->minPrice = $v; }
    public function setBooked(int $v): void { $this->booked = $v; }
    public function setSaved(bool $v): void { $this->saved = $v; }

    public static function fromArray(array $r): self
    {
        $e = new self();
        $e->setId((int) ($r['id'] ?? 0));
        $e->setTitle((string) ($r['title'] ?? ''));
        $e->setCategory((string) ($r['category'] ?? 'culture'));
        $e->setDescription((string) ($r['description'] ?? ''));
        $e->setVenue((string) ($r['venue'] ?? ''));
        $e->setCity((string) ($r['city'] ?? 'Tunis'));
        $e->setAddress((string) ($r['address'] ?? ''));
        $e->setLatitude(isset($r['latitude']) && $r['latitude'] !== '' ? (float) $r['latitude'] : null);
        $e->setLongitude(isset($r['longitude']) && $r['longitude'] !== '' ? (float) $r['longitude'] : null);
        $e->setStartsAt((string) ($r['starts_at'] ?? ''));
        $e->setEndsAt((string) ($r['ends_at'] ?? ''));
        $e->setCoverImage(!empty($r['cover_image']) ? (string) $r['cover_image'] : null);
        $e->setStatus((string) ($r['status'] ?? 'published'));
        $e->setFeatured(!empty($r['featured']));
        $e->setActivityCount((int) ($r['activity_count'] ?? 0));
        $e->setCapacity((int) ($r['capacity'] ?? 0));
        $e->setBooked((int) ($r['booked'] ?? 0));
        $e->setSeatsLeft((int) ($r['capacity'] ?? 0) - (int) ($r['booked'] ?? 0));
        $e->setMinPrice(isset($r['min_price']) && $r['min_price'] !== null ? (float) $r['min_price'] : null);
        $e->setSaved(!empty($r['saved']));
        return $e;
    }
}
