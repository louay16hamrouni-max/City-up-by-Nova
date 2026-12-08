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

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getReviewCount(): int { return $this->reviewCount; }
    public function getAverageRating(): float { return $this->averageRating; }

    public function setId(int $v): void { $this->id = $v; }
    public function setName(string $v): void { $this->name = $v; }
    public function setType(string $v): void { $this->type = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setReviewCount(int $v): void { $this->reviewCount = $v; }
    public function setAverageRating(float $v): void { $this->averageRating = $v; }

    public static function fromArray(array $row): self
    {
        $t = new self();
        $t->setId((int) ($row['id'] ?? 0));
        $t->setName((string) ($row['name'] ?? ''));
        $t->setType((string) ($row['type'] ?? 'business'));
        $t->setCreatedAt((string) ($row['created_at'] ?? ''));
        $t->setReviewCount((int) ($row['review_count'] ?? 0));
        $t->setAverageRating((float) ($row['average_rating'] ?? 0));
        return $t;
    }
}
