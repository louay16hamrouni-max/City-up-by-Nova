<?php
declare(strict_types=1);

final class WalletService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function forUser(int $userId): WalletModel
    {
        $this->db->prepare('INSERT IGNORE INTO wallets (user_id) VALUES (:u)')->execute(['u' => $userId]);
        $q = $this->db->prepare('SELECT * FROM wallets WHERE user_id = :u LIMIT 1');
        $q->execute(['u' => $userId]);
        return WalletModel::fromArray($q->fetch());
    }

    public function lockForUser(int $userId): WalletModel
    {
        $this->forUser($userId);
        $q = $this->db->prepare('SELECT * FROM wallets WHERE user_id = :u LIMIT 1 FOR UPDATE');
        $q->execute(['u' => $userId]);
        return WalletModel::fromArray($q->fetch());
    }

    public function move(WalletModel $wallet, string $direction, string $reason, float $amount, string $label, ?int $paymentId): float
    {
        $amount = round($amount, 3);
        if ($amount <= 0) {
            return $wallet->getBalance();
        }
        $sign = $direction === 'credit' ? '+' : '-';
        $this->db->prepare('UPDATE wallets SET balance = balance ' . $sign . ' :a WHERE id = :id')
            ->execute(['a' => $amount, 'id' => $wallet->getId()]);
        $q = $this->db->prepare('SELECT balance FROM wallets WHERE id = :id');
        $q->execute(['id' => $wallet->getId()]);
        $balance = (float) $q->fetchColumn();
        $this->db->prepare(
            'INSERT INTO wallet_transactions (wallet_id, payment_id, direction, reason, amount, balance_after, label)
             VALUES (:w, :p, :d, :r, :a, :b, :l)'
        )->execute([
            'w' => $wallet->getId(), 'p' => $paymentId, 'd' => $direction, 'r' => $reason,
            'a' => $amount, 'b' => $balance, 'l' => mb_substr($label, 0, 160),
        ]);
        $wallet->setBalance($balance);
        return $balance;
    }

    public function addPoints(WalletModel $wallet, int $points): void
    {
        if ($points === 0) {
            return;
        }
        if ($points > 0) {
            $this->db->prepare('UPDATE wallets SET points = points + :p WHERE id = :id')->execute(['p' => $points, 'id' => $wallet->getId()]);
        } else {
            $this->db->prepare('UPDATE wallets SET points = GREATEST(0, CAST(points AS SIGNED) + :p) WHERE id = :id')->execute(['p' => $points, 'id' => $wallet->getId()]);
        }
    }

    public const POINTS_RATE = 100;
    public const POINTS_MIN = 500;
    public const POINTS_DAILY_MAX = 2000;

    public function redeemedToday(int $walletId): int
    {
        $q = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM wallet_transactions WHERE wallet_id = :w AND reason = 'points' AND created_at >= CURDATE()"
        );
        $q->execute(['w' => $walletId]);
        return (int) round(((float) $q->fetchColumn()) * self::POINTS_RATE);
    }

    public function redeemPoints(int $userId, string $raw): array
    {
        if (!preg_match('/^\d{1,6}$/D', $raw)) {
            return [false, 'Please enter a whole number of points.'];
        }
        $points = (int) $raw;
        if ($points < self::POINTS_MIN) {
            return [false, 'The minimum redemption is ' . self::POINTS_MIN . ' points.'];
        }
        if ($points % self::POINTS_RATE !== 0) {
            return [false, 'Points are redeemed in multiples of ' . self::POINTS_RATE . '.'];
        }
        $this->db->beginTransaction();
        try {
            $wallet = $this->lockForUser($userId);
            if ($points > $wallet->getPoints()) {
                $this->db->rollBack();
                return [false, 'You only have ' . number_format($wallet->getPoints(), 0, '.', ' ') . ' City Points.'];
            }
            $room = self::POINTS_DAILY_MAX - $this->redeemedToday($wallet->getId());
            if ($points > $room) {
                $this->db->rollBack();
                return [false, 'Daily redemption limit is ' . number_format(self::POINTS_DAILY_MAX, 0, '.', ' ') . ' points. You can still redeem ' . max(0, $room) . ' today.'];
            }
            $value = round($points / self::POINTS_RATE, 3);
            $this->addPoints($wallet, -$points);
            $this->move($wallet, 'credit', 'points', $value, 'Redeemed ' . $points . ' City Points', null);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[CityUp] Points redemption error: ' . $e->getMessage());
            return [false, 'The redemption could not be completed.'];
        }
        Audit::log('points_redeem', 'user', $userId, $points . ' points · ' . money($value));
        return [true, $points . ' points converted into ' . money($value) . ' in your City Wallet.'];
    }

    public function countLedger(int $walletId): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM wallet_transactions WHERE wallet_id = :w');
        $q->execute(['w' => $walletId]);
        return (int) $q->fetchColumn();
    }

    public function ledger(int $walletId, int $limit, int $offset): array
    {
        $q = $this->db->prepare('SELECT * FROM wallet_transactions WHERE wallet_id = :w ORDER BY id DESC LIMIT :l OFFSET :o');
        $q->bindValue(':w', $walletId, PDO::PARAM_INT);
        $q->bindValue(':l', $limit, PDO::PARAM_INT);
        $q->bindValue(':o', $offset, PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    public function totalFloat(): float
    {
        return (float) $this->db->query('SELECT COALESCE(SUM(balance), 0) FROM wallets')->fetchColumn();
    }
}
