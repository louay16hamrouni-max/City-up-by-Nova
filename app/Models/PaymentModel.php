<?php
declare(strict_types=1);

class PaymentModel
{
    public const PURPOSES = [
        'subscription' => ['Premium pack', 'fa-crown'],
        'topup'        => ['Wallet top-up', 'fa-wallet'],
        'taxi'         => ['Taxi ride', 'fa-taxi'],
        'private_car'  => ['Private car', 'fa-car-side'],
        'hotel'        => ['Hotel stay', 'fa-hotel'],
        'experience'   => ['Experience', 'fa-ticket'],
    ];
    public const STATUSES = ['paid', 'failed', 'refunded'];
    public const HIGH_VALUE = 1000.0;

    private int $id = 0;
    private int $userId = 0;
    private ?int $methodId = null;
    private ?int $subscriptionId = null;
    private string $reference = '';
    private string $purpose = 'subscription';
    private string $description = '';
    private string $source = 'card';
    private string $cardLabel = '';
    private float $subtotal = 0.0;
    private float $discount = 0.0;
    private float $amount = 0.0;
    private float $cashback = 0.0;
    private int $pointsEarned = 0;
    private string $currency = 'TND';
    private string $status = 'paid';
    private string $failureReason = '';
    private string $promoCode = '';
    private string $subMode = '';
    private int $subMonths = 0;
    private string $createdAt = '';
    private string $username = '';
    private int $invoiceId = 0;
    private string $invoiceNumber = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getMethodId(): ?int { return $this->methodId; }
    public function getSubscriptionId(): ?int { return $this->subscriptionId; }
    public function getReference(): string { return $this->reference; }
    public function getPurpose(): string { return $this->purpose; }
    public function getDescription(): string { return $this->description; }
    public function getSource(): string { return $this->source; }
    public function getCardLabel(): string { return $this->cardLabel; }
    public function getSubtotal(): float { return $this->subtotal; }
    public function getDiscount(): float { return $this->discount; }
    public function getAmount(): float { return $this->amount; }
    public function getCashback(): float { return $this->cashback; }
    public function getPointsEarned(): int { return $this->pointsEarned; }
    public function getCurrency(): string { return $this->currency; }
    public function getStatus(): string { return $this->status; }
    public function getFailureReason(): string { return $this->failureReason; }
    public function getPromoCode(): string { return $this->promoCode; }
    public function getSubMode(): string { return $this->subMode; }
    public function getSubMonths(): int { return $this->subMonths; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUsername(): string { return $this->username; }
    public function getInvoiceId(): int { return $this->invoiceId; }
    public function getInvoiceNumber(): string { return $this->invoiceNumber; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setMethodId(?int $v): void { $this->methodId = $v; }
    public function setSubscriptionId(?int $v): void { $this->subscriptionId = $v; }
    public function setReference(string $v): void { $this->reference = $v; }
    public function setPurpose(string $v): void { $this->purpose = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setSource(string $v): void { $this->source = $v; }
    public function setCardLabel(string $v): void { $this->cardLabel = $v; }
    public function setSubtotal(float $v): void { $this->subtotal = $v; }
    public function setDiscount(float $v): void { $this->discount = $v; }
    public function setAmount(float $v): void { $this->amount = $v; }
    public function setCashback(float $v): void { $this->cashback = $v; }
    public function setPointsEarned(int $v): void { $this->pointsEarned = $v; }
    public function setCurrency(string $v): void { $this->currency = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setFailureReason(string $v): void { $this->failureReason = $v; }
    public function setPromoCode(string $v): void { $this->promoCode = $v; }
    public function setSubMode(string $v): void { $this->subMode = $v; }
    public function setSubMonths(int $v): void { $this->subMonths = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setUsername(string $v): void { $this->username = $v; }
    public function setInvoiceId(int $v): void { $this->invoiceId = $v; }
    public function setInvoiceNumber(string $v): void { $this->invoiceNumber = $v; }

    public function isHighValue(): bool { return $this->status === 'paid' && $this->purpose !== 'topup' && $this->amount >= self::HIGH_VALUE; }
    public function purposeLabel(): string { return self::PURPOSES[$this->purpose][0] ?? $this->purpose; }
    public function purposeIcon(): string { return self::PURPOSES[$this->purpose][1] ?? 'fa-receipt'; }
    public function sourceLabel(): string { return $this->source === 'wallet' ? 'City Wallet' : ($this->cardLabel !== '' ? $this->cardLabel : 'Card'); }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->setId((int) ($row['id'] ?? 0));
        $p->setUserId((int) ($row['user_id'] ?? 0));
        $p->setMethodId(isset($row['method_id']) ? (int) $row['method_id'] : null);
        $p->setSubscriptionId(isset($row['subscription_id']) ? (int) $row['subscription_id'] : null);
        $p->setReference((string) ($row['reference'] ?? ''));
        $p->setPurpose((string) ($row['purpose'] ?? 'subscription'));
        $p->setDescription((string) ($row['description'] ?? ''));
        $p->setSource((string) ($row['source'] ?? 'card'));
        $p->setCardLabel((string) ($row['card_label'] ?? ''));
        $p->setSubtotal((float) ($row['subtotal'] ?? 0));
        $p->setDiscount((float) ($row['discount'] ?? 0));
        $p->setAmount((float) ($row['amount'] ?? 0));
        $p->setCashback((float) ($row['cashback'] ?? 0));
        $p->setPointsEarned((int) ($row['points_earned'] ?? 0));
        $p->setCurrency((string) ($row['currency'] ?? 'TND'));
        $p->setStatus((string) ($row['status'] ?? 'paid'));
        $p->setFailureReason((string) ($row['failure_reason'] ?? ''));
        $p->setPromoCode((string) ($row['promo_code'] ?? ''));
        $p->setSubMode((string) ($row['sub_mode'] ?? ''));
        $p->setSubMonths((int) ($row['sub_months'] ?? 0));
        $p->setCreatedAt((string) ($row['created_at'] ?? ''));
        $p->setUsername((string) ($row['username'] ?? ''));
        $p->setInvoiceId((int) ($row['invoice_id'] ?? 0));
        $p->setInvoiceNumber((string) ($row['invoice_number'] ?? ''));
        return $p;
    }
}
