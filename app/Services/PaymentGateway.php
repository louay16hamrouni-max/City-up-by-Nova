<?php
declare(strict_types=1);

final class PaymentGateway
{
    private const DECLINES = [
        '0002' => 'Your bank declined this card.',
        '9995' => 'Insufficient funds on this card.',
        '0069' => 'This card has expired according to your bank.',
        '0341' => 'This card was reported lost or stolen.',
    ];

    public static function authorize(string $last4, float $amount): array
    {
        if (isset(self::DECLINES[$last4])) {
            return [false, self::DECLINES[$last4]];
        }
        if ($amount > 5000.0) {
            return [false, 'This amount exceeds the single payment limit of 5 000 TND.'];
        }
        return [true, ''];
    }

    public static function reference(): string
    {
        return 'CU-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
}
