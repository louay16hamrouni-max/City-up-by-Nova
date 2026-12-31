<?php
declare(strict_types=1);

class TargetModel
{
    public const TYPES = ['business' => 'Commerce', 'event' => 'Événement', 'place' => 'Lieu'];

    private int $id = 0;
    private string $name = '';
    private string $type = 'business';
    private string $createdAt = '';
    private int $reviewCount = 0;
    private float $averageRating = 0.0;
    private float $recentAverage = 0.0;
    private int $recentCount = 0;

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getReviewCount(): int { return $this->reviewCount; }
    public function getAverageRating(): float { return $this->averageRating; }
    public function getRecentAverage(): float { return $this->recentAverage; }
    public function getRecentCount(): int { return $this->recentCount; }
    public function getTrend(): string
    {
        if ($this->recentCount < 2) { return 'stable'; }
        $difference = $this->recentAverage - $this->averageRating;
        if ($difference >= 0.25) { return 'up'; }
        if ($difference <= -0.25) { return 'down'; }
        return 'stable';
    }

    public function setId(int $v): void { $this->id = $v; }
    public function setName(string $v): void { $this->name = $v; }
    public function setType(string $v): void { $this->type = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setReviewCount(int $v): void { $this->reviewCount = $v; }
    public function setAverageRating(float $v): void { $this->averageRating = $v; }
    public function setRecentAverage(float $v): void { $this->recentAverage = $v; }
    public function setRecentCount(int $v): void { $this->recentCount = $v; }

    public static function fromArray(array $row): self
    {
        $t = new self();
        $t->setId((int) ($row['id'] ?? 0));
        $t->setName((string) ($row['name'] ?? ''));
        $t->setType((string) ($row['type'] ?? 'business'));
        $t->setCreatedAt((string) ($row['created_at'] ?? ''));
        $t->setReviewCount((int) ($row['review_count'] ?? 0));
        $t->setAverageRating((float) ($row['average_rating'] ?? 0));
        $t->setRecentAverage((float) ($row['recent_average'] ?? 0));
        $t->setRecentCount((int) ($row['recent_count'] ?? 0));
        return $t;
    }
}
