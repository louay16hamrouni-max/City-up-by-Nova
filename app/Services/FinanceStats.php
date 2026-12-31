<?php
declare(strict_types=1);

final class FinanceStats
{
    public const DAYS = 14;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function revenueByDay(): array
    {
        $q = $this->db->query(
            "SELECT DATE(created_at) AS d, SUM(amount) AS total, COUNT(*) AS n FROM payments
             WHERE status = 'paid' AND purpose <> 'topup' AND created_at >= DATE_SUB(CURDATE(), INTERVAL " . (self::DAYS - 1) . ' DAY)
             GROUP BY DATE(created_at)'
        );
        $found = [];
        foreach ($q->fetchAll() as $row) {
            $found[$row['d']] = [(float) $row['total'], (int) $row['n']];
        }
        $days = [];
        for ($i = self::DAYS - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime('-' . $i . ' day'));
            $days[] = ['date' => $d, 'total' => $found[$d][0] ?? 0.0, 'count' => $found[$d][1] ?? 0];
        }
        return $days;
    }

    public function byPurpose(): array
    {
        $q = $this->db->query(
            "SELECT purpose, SUM(amount) AS total, COUNT(*) AS n FROM payments
             WHERE status = 'paid' AND purpose <> 'topup' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY purpose ORDER BY total DESC"
        );
        return $q->fetchAll();
    }

    public function packMix(): array
    {
        $q = $this->db->query(
            "SELECT p.name, p.accent, p.price_monthly, COUNT(s.id) AS members
             FROM subscription_packs p
             LEFT JOIN user_subscriptions s ON s.pack_id = p.id AND s.status <> 'expired' AND s.ends_at > NOW()
             WHERE p.is_active = 1 GROUP BY p.id ORDER BY p.tier_rank"
        );
        return $q->fetchAll();
    }

    public function topSpenders(int $limit = 5): array
    {
        $q = $this->db->prepare(
            "SELECT u.username, SUM(p.amount) AS total, COUNT(*) AS n FROM payments p JOIN users u ON u.id = p.user_id
             WHERE p.status = 'paid' AND p.purpose <> 'topup' AND p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY p.user_id ORDER BY total DESC LIMIT :l"
        );
        $q->bindValue(':l', $limit, PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    public function expiringSoon(int $days = 7): array
    {
        $q = $this->db->prepare(
            "SELECT s.id, s.ends_at, s.auto_renew, s.status, u.username, p.name AS pack_name, w.balance
             FROM user_subscriptions s JOIN users u ON u.id = s.user_id JOIN subscription_packs p ON p.id = s.pack_id
             LEFT JOIN wallets w ON w.user_id = s.user_id
             WHERE s.status IN ('active', 'cancelled') AND s.ends_at > NOW() AND s.ends_at <= DATE_ADD(NOW(), INTERVAL :d DAY)
             ORDER BY s.ends_at LIMIT 10"
        );
        $q->bindValue(':d', $days, PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    public function risk(): array
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)), 0) AS failed_24h,
                    COALESCE(SUM(status = 'paid' AND purpose <> 'topup' AND amount >= " . PaymentModel::HIGH_VALUE . '), 0) AS high_value
             FROM payments'
        )->fetch();
        $locked = (int) $this->db->query(
            "SELECT COUNT(*) FROM (SELECT user_id FROM payments WHERE status = 'failed' AND source = 'card'
               AND created_at > DATE_SUB(NOW(), INTERVAL " . PaymentGuard::FAIL_WINDOW_MINUTES . ' MINUTE)
               GROUP BY user_id HAVING COUNT(*) >= ' . PaymentGuard::FAIL_LIMIT . ') t'
        )->fetchColumn();
        $promos = $this->db->query(
            'SELECT COUNT(*) AS n, COALESCE(SUM(amount_off), 0) AS off FROM promo_redemptions'
        )->fetch();
        return [
            'failed24' => (int) $row['failed_24h'], 'highValue' => (int) $row['high_value'], 'locked' => $locked,
            'promoUses' => (int) $promos['n'], 'promoOff' => (float) $promos['off'],
        ];
    }
}
