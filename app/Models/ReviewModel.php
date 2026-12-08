<?php
declare(strict_types=1);

class ReviewModel
{
    public const STATUSES = ['pending', 'approved', 'rejected'];
    public const REPORT_REASONS = ['spam' => 'Spam', 'offensive' => 'Contenu offensant', 'fake' => 'Faux avis', 'other' => 'Autre'];
    public const REPORT_THRESHOLD = 3;

    private int $id = 0;
    private int $targetId = 0;
    private int $userId = 0;
    private int $rating = 5;
    private string $comment = '';
    private string $status = 'pending';
    private string $createdAt = '';
    private string $updatedAt = '';
    private string $authorName = '';
    private string $targetName = '';
    private string $targetType = 'business';
    private int $reportCount = 0;

    public function getId(): int { return $this->id; }
    public function getTargetId(): int { return $this->targetId; }
    public function getUserId(): int { return $this->userId; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getTargetName(): string { return $this->targetName; }
    public function getTargetType(): string { return $this->targetType; }
    public function getReportCount(): int { return $this->reportCount; }
    public function getTargetTypeLabel(): string { return TargetModel::TYPES[$this->targetType] ?? $this->targetType; }

    public function setId(int $v): void { $this->id = $v; }
    public function setTargetId(int $v): void { $this->targetId = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setRating(int $v): void { $this->rating = $v; }
    public function setComment(string $v): void { $this->comment = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setUpdatedAt(string $v): void { $this->updatedAt = $v; }
    public function setAuthorName(string $v): void { $this->authorName = $v; }
    public function setTargetName(string $v): void { $this->targetName = $v; }
    public function setTargetType(string $v): void { $this->targetType = $v; }
    public function setReportCount(int $v): void { $this->reportCount = $v; }

    public function stars(): string
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }

    public static function fromArray(array $row): self
    {
        $r = new self();
        $r->setId((int) ($row['id'] ?? 0));
        $r->setTargetId((int) ($row['target_id'] ?? 0));
        $r->setUserId((int) ($row['user_id'] ?? 0));
        $r->setRating((int) ($row['rating'] ?? 5));
        $r->setComment((string) ($row['comment'] ?? ''));
        $r->setStatus((string) ($row['status'] ?? 'pending'));
        $r->setCreatedAt((string) ($row['created_at'] ?? ''));
        $r->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        $r->setAuthorName((string) ($row['author_name'] ?? ''));
        $r->setTargetName((string) ($row['target_name'] ?? ''));
        $r->setTargetType((string) ($row['target_type'] ?? 'business'));
        $r->setReportCount((int) ($row['report_count'] ?? 0));
        return $r;
    }
}
