<?php
declare(strict_types=1);

final class PayerInput
{
    public string $source = 'wallet';
    public int $methodId = 0;
    public string $savedCvv = '';
    public string $number = '';
    public string $holder = '';
    public string $expiry = '';
    public string $newCvv = '';
    public bool $save = false;

    public static function fromPost(): self
    {
        $p = new self();
        $source = post('pay_source', 'wallet');
        $p->source = in_array($source, ['wallet', 'saved', 'new'], true) ? $source : 'wallet';
        $p->methodId = positiveInt($_POST['method_id'] ?? null);
        $p->savedCvv = preg_replace('/\D/', '', post('saved_cvv')) ?? '';
        $p->number = preg_replace('/[\s-]/', '', post('card_number')) ?? '';
        $p->holder = post('card_holder');
        $p->expiry = post('card_expiry');
        $p->newCvv = preg_replace('/\D/', '', post('card_cvv')) ?? '';
        $p->save = isset($_POST['save_card']);
        return $p;
    }

    public static function wallet(): self
    {
        return new self();
    }

    public function isCard(): bool
    {
        return $this->source !== 'wallet';
    }
}
