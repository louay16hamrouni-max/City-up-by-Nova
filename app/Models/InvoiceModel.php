<?php
declare(strict_types=1);

class InvoiceModel
{
    private int $id = 0;
    private int $paymentId = 0;
    private int $userId = 0;
    private string $number = '';
    private string $customerName = '';
    private string $customerEmail = '';
    private float $subtotalHt = 0.0;
    private float $vatRate = 0.0;
    private float $vatAmount = 0.0;
    private float $total = 0.0;
    private string $status = 'issued';
    private string $issuedAt = '';
    private string $description = '';
    private string $reference = '';
    private string $purpose = 'subscription';
    private string $source = 'card';
    private string $cardLabel = '';
    private float $discount = 0.0;

    public function getId(): int { return $this->id; }
    public function getPaymentId(): int { return $this->paymentId; }
    public function getUserId(): int { return $this->userId; }
    public function getNumber(): string { return $this->number; }
    public function getCustomerName(): string { return $this->customerName; }
    public function getCustomerEmail(): string { return $this->customerEmail; }
    public function getSubtotalHt(): float { return $this->subtotalHt; }
    public function getVatRate(): float { return $this->vatRate; }
    public function getVatAmount(): float { return $this->vatAmount; }
    public function getTotal(): float { return $this->total; }
    public function getStatus(): string { return $this->status; }
    public function getIssuedAt(): string { return $this->issuedAt; }
    public function getDescription(): string { return $this->description; }
    public function getReference(): string { return $this->reference; }
    public function getPurpose(): string { return $this->purpose; }
    public function getSource(): string { return $this->source; }
    public function getCardLabel(): string { return $this->cardLabel; }
    public function getDiscount(): float { return $this->discount; }

    public function setId(int $v): void { $this->id = $v; }
    public function setPaymentId(int $v): void { $this->paymentId = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setNumber(string $v): void { $this->number = $v; }
    public function setCustomerName(string $v): void { $this->customerName = $v; }
    public function setCustomerEmail(string $v): void { $this->customerEmail = $v; }
    public function setSubtotalHt(float $v): void { $this->subtotalHt = $v; }
    public function setVatRate(float $v): void { $this->vatRate = $v; }
    public function setVatAmount(float $v): void { $this->vatAmount = $v; }
    public function setTotal(float $v): void { $this->total = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setIssuedAt(string $v): void { $this->issuedAt = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setReference(string $v): void { $this->reference = $v; }
    public function setPurpose(string $v): void { $this->purpose = $v; }
    public function setSource(string $v): void { $this->source = $v; }
    public function setCardLabel(string $v): void { $this->cardLabel = $v; }
    public function setDiscount(float $v): void { $this->discount = $v; }

    public function sourceLabel(): string { return $this->source === 'wallet' ? 'City Wallet' : ($this->cardLabel !== '' ? $this->cardLabel : 'Card'); }
    public function purposeLabel(): string { return PaymentModel::PURPOSES[$this->purpose][0] ?? $this->purpose; }

    public static function fromArray(array $row): self
    {
        $i = new self();
        $i->setId((int) ($row['id'] ?? 0));
        $i->setPaymentId((int) ($row['payment_id'] ?? 0));
        $i->setUserId((int) ($row['user_id'] ?? 0));
        $i->setNumber((string) ($row['number'] ?? ''));
        $i->setCustomerName((string) ($row['customer_name'] ?? ''));
        $i->setCustomerEmail((string) ($row['customer_email'] ?? ''));
        $i->setSubtotalHt((float) ($row['subtotal_ht'] ?? 0));
        $i->setVatRate((float) ($row['vat_rate'] ?? 0));
        $i->setVatAmount((float) ($row['vat_amount'] ?? 0));
        $i->setTotal((float) ($row['total'] ?? 0));
        $i->setStatus((string) ($row['status'] ?? 'issued'));
        $i->setIssuedAt((string) ($row['issued_at'] ?? ''));
        $i->setDescription((string) ($row['description'] ?? ''));
        $i->setReference((string) ($row['reference'] ?? ''));
        $i->setPurpose((string) ($row['purpose'] ?? 'subscription'));
        $i->setSource((string) ($row['source'] ?? 'card'));
        $i->setCardLabel((string) ($row['card_label'] ?? ''));
        $i->setDiscount((float) ($row['discount'] ?? 0));
        return $i;
    }
}
