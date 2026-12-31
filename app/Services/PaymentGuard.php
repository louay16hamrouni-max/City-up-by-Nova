<?php
declare(strict_types=1);

final class PaymentGuard
{
    public const FAIL_LIMIT = 3;
    public const FAIL_WINDOW_MINUTES = 15;

    public static function check(PDO $db, int $userId, float $amount, string $source, string $purpose, SubscriptionPackModel $pack): ?string
    {
        if ($source === 'card') {
            $q = $db->prepare(
                "SELECT created_at FROM payments WHERE user_id = :u AND status = 'failed' AND source = 'card' AND reference <> ''
                   AND created_at > DATE_SUB(NOW(), INTERVAL " . self::FAIL_WINDOW_MINUTES . ' MINUTE) ORDER BY id DESC'
            );
            $q->execute(['u' => $userId]);
            $failures = $q->fetchAll(PDO::FETCH_COLUMN);
            if (count($failures) >= self::FAIL_LIMIT) {
                $left = max(1, self::FAIL_WINDOW_MINUTES - (int) floor((time() - strtotime((string) $failures[0])) / 60));
                return 'Too many declined card attempts. Card payments are paused for about ' . $left . ' minute' . ($left > 1 ? 's' : '') . ': pay with your City Wallet or try again later.';
            }
        }
        if ($purpose !== 'topup' && $amount > 0) {
            $spent = self::spentToday($db, $userId);
            if ($spent + $amount > $pack->getDailyLimit()) {
                $room = max(0.0, $pack->getDailyLimit() - $spent);
                return 'Daily spending limit reached: your ' . $pack->getName() . ' pack allows ' . money($pack->getDailyLimit())
                    . ' per day and you can still spend ' . money($room) . ' today. Upgrade your pack for a higher limit.';
            }
        }
        return null;
    }

    public static function spentToday(PDO $db, int $userId): float
    {
        $q = $db->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM payments
             WHERE user_id = :u AND status = 'paid' AND purpose <> 'topup' AND created_at >= CURDATE()"
        );
        $q->execute(['u' => $userId]);
        return (float) $q->fetchColumn();
    }
}
