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
    private int $votesUp = 0;
    private int $votesDown = 0;
    private int $authorApproved = 0;
    private int $authorRejected = 0;
    private string $replyContent = '';
    private string $replyAuthor = '';
    private string $replyDate = '';
    private string $flagReasons = '';
    private string $photo = '';
    private bool $anonymous = false;

    public function getId(): int { return $this->id; }
    public function getTargetId(): int { return $this->targetId; }
    public function getUserId(): int { return $this->userId; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    /** Real author: only for the author himself and the moderation team. */
    public function getAuthorName(): string { return $this->authorName; }
    public function isAnonymous(): bool { return $this->anonymous; }
    /** Name shown to the public: never reveals the author of an anonymous review. */
    public function getPublicName(): string { return $this->anonymous ? 'Anonyme' : $this->authorName; }
    public function getTargetName(): string { return $this->targetName; }
    public function getTargetType(): string { return $this->targetType; }
    public function getReportCount(): int { return $this->reportCount; }
    public function getVotesUp(): int { return $this->votesUp; }
    public function getVotesDown(): int { return $this->votesDown; }
    public function getAuthorApproved(): int { return $this->authorApproved; }
    public function getAuthorRejected(): int { return $this->authorRejected; }
    public function getReplyContent(): string { return $this->replyContent; }
    public function getReplyAuthor(): string { return $this->replyAuthor; }
    public function getReplyDate(): string { return $this->replyDate; }
    public function getFlagReasons(): string { return $this->flagReasons; }
    public function getPhoto(): string { return $this->photo; }
    public function hasPhoto(): bool { return $this->photo !== ''; }
    public function getPhotoUrl(): string { return $this->photo === '' ? '' : ReviewRules::PHOTO_DIR . '/' . $this->photo; }
    public function getHelpfulScore(): int { return $this->votesUp - $this->votesDown; }
    public function hasReply(): bool { return $this->replyContent !== ''; }
    public function getAuthorScore(): int { return ReviewRules::scoreFrom($this->authorApproved, $this->authorRejected); }
    public function getAuthorLevel(): string { return ReviewRules::levelOf($this->getAuthorScore()); }
    public function isTrustedAuthor(): bool { return $this->getAuthorLevel() === 'trusted'; }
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
    public function setVotesUp(int $v): void { $this->votesUp = $v; }
    public function setVotesDown(int $v): void { $this->votesDown = $v; }
    public function setAuthorApproved(int $v): void { $this->authorApproved = $v; }
    public function setAuthorRejected(int $v): void { $this->authorRejected = $v; }
    public function setReplyContent(string $v): void { $this->replyContent = $v; }
    public function setReplyAuthor(string $v): void { $this->replyAuthor = $v; }
    public function setReplyDate(string $v): void { $this->replyDate = $v; }
    public function setFlagReasons(string $v): void { $this->flagReasons = $v; }
    public function setPhoto(string $v): void { $this->photo = $v; }
    public function setAnonymous(bool $v): void { $this->anonymous = $v; }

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
        $r->setVotesUp((int) ($row['votes_up'] ?? 0));
        $r->setVotesDown((int) ($row['votes_down'] ?? 0));
        $r->setAuthorApproved((int) ($row['author_approved'] ?? 0));
        $r->setAuthorRejected((int) ($row['author_rejected'] ?? 0));
        $r->setReplyContent((string) ($row['reply_content'] ?? ''));
        $r->setReplyAuthor((string) ($row['reply_author'] ?? ''));
        $r->setReplyDate((string) ($row['reply_date'] ?? ''));
        $r->setFlagReasons((string) ($row['flag_reasons'] ?? ''));
        $r->setPhoto((string) ($row['photo'] ?? ''));
        $r->setAnonymous(!empty($row['is_anonymous']));
        return $r;
    }
}
