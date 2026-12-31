<?php
declare(strict_types=1);

final class SubscriptionService
{
    public const RENEWAL_GRACE_DAYS = 3;

    private const SELECT =
        'SELECT s.*, u.username, u.email, p.name AS pack_name, p.code AS pack_code, p.accent AS pack_accent,
                p.icon AS pack_icon, p.tier_rank AS pack_rank,
                TIMESTAMPDIFF(SECOND, NOW(), s.ends_at) AS secs_left,
                TIMESTAMPDIFF(SECOND, s.starts_at, s.ends_at) AS secs_total
         FROM user_subscriptions s
         JOIN users u ON u.id = s.user_id
         JOIN subscription_packs p ON p.id = s.pack_id';

    private static array $packCache = [];

    private PDO $db;
    private PackService $packs;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->packs = new PackService();
    }

    public function expireDue(): void
    {
        $this->db->exec(
            "UPDATE user_subscriptions SET status = 'expired'
             WHERE status IN ('active', 'cancelled') AND ends_at <= NOW()
               AND (status = 'cancelled' OR auto_renew = 0 OR ends_at <= DATE_SUB(NOW(), INTERVAL " . self::RENEWAL_GRACE_DAYS . ' DAY))'
        );
    }

    public function current(int $userId): ?UserSubscriptionModel
    {
        $q = $this->db->prepare(
            self::SELECT . " WHERE s.user_id = :u AND s.status IN ('active', 'cancelled') AND s.ends_at > NOW()
             ORDER BY p.tier_rank DESC, s.ends_at DESC LIMIT 1"
        );
        $q->execute(['u' => $userId]);
        $row = $q->fetch();
        return $row ? UserSubscriptionModel::fromArray($row) : null;
    }

    public function activePack(int $userId): SubscriptionPackModel
    {
        if (isset(self::$packCache[$userId])) {
            return self::$packCache[$userId];
        }
        $current = $this->current($userId);
        $pack = $current ? $this->packs->find($current->getPackId()) : null;
        return self::$packCache[$userId] = $pack ?? $this->packs->baseline();
    }

    public static function forgetCache(int $userId): void
    {
        unset(self::$packCache[$userId]);
    }

    public function history(int $userId): array
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE s.user_id = :u ORDER BY s.id DESC');
        $q->execute(['u' => $userId]);
        return array_map([UserSubscriptionModel::class, 'fromArray'], $q->fetchAll());
    }

    public function findOwned(int $id, int $userId): ?UserSubscriptionModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE s.id = :id AND s.user_id = :u LIMIT 1');
        $q->execute(['id' => $id, 'u' => $userId]);
        $row = $q->fetch();
        return $row ? UserSubscriptionModel::fromArray($row) : null;
    }

    public function find(int $id): ?UserSubscriptionModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE s.id = :id LIMIT 1');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        return $row ? UserSubscriptionModel::fromArray($row) : null;
    }

    public function preview(int $userId, SubscriptionPackModel $pack, int $months): array
    {
        $quote = $this->packs->quote($pack, $months);
        $current = $this->current($userId);
        $mode = 'new';
        $credit = 0.0;
        $message = '';

        if (!$pack->isActive()) {
            $mode = 'blocked';
            $message = 'This pack is no longer on sale.';
        } elseif ($pack->isFree()) {
            $mode = 'blocked';
            $message = $pack->getName() . ' is included for every member: there is nothing to buy.';
        } elseif ($current) {
            if ($current->getPackId() === $pack->getId()) {
                $mode = 'renew';
                $message = 'Your ' . $pack->getName() . ' pack will be extended from ' . substr($current->getEndsAt(), 0, 10) . '.';
            } elseif ($pack->getTierRank() > $current->getPackRank()) {
                $mode = 'upgrade';
                if ($current->getPricePaid() > 0 && $current->getSecsTotal() > 0) {
                    $fraction = max(0, $current->getSecsLeft()) / $current->getSecsTotal();
                    $credit = round($current->getPricePaid() * $fraction, 3);
                }
                $credit = min($credit, $quote['total']);
                $message = 'Upgrade from ' . $current->getPackName() . ': the unused part of your current pack is credited to you.';
            } else {
                $mode = 'blocked';
                $message = 'You already have ' . $current->getPackName() . ' until ' . substr($current->getEndsAt(), 0, 10) . '. You can switch to a lower pack once it ends.';
            }
        }

        $discount = round($quote['discount'] + $credit, 3);
        return [
            'quote' => $quote, 'mode' => $mode, 'credit' => $credit, 'message' => $message,
            'subtotal' => $quote['gross'], 'discount' => $discount, 'amount' => round($quote['gross'] - $discount, 3),
            'current' => $current,
        ];
    }

    public function purchase(int $userId, SubscriptionPackModel $pack, int $months, PayerInput $payer, bool $autoRenew): array
    {
        if (!isset(PackService::DURATIONS[$months])) {
            return ['ok' => false, 'errors' => ['Please choose a valid duration.'], 'payment' => null, 'notice' => ''];
        }
        $preview = $this->preview($userId, $pack, $months);
        if ($preview['mode'] === 'blocked') {
            return ['ok' => false, 'errors' => [$preview['message']], 'payment' => null, 'notice' => ''];
        }

        $description = 'Premium pack ' . $pack->getName() . ' · ' . PackService::durationLabel($months)
            . ($preview['mode'] === 'renew' ? ' (renewal)' : ($preview['mode'] === 'upgrade' ? ' (upgrade)' : ''));
        $current = $preview['current'];

        $after = function () use ($preview, $current, $userId, $pack, $months, $autoRenew): int {
            if ($preview['mode'] === 'renew' && $current) {
                $this->db->prepare(
                    "UPDATE user_subscriptions SET ends_at = DATE_ADD(ends_at, INTERVAL :m MONTH), duration_months = duration_months + :m2,
                       price_paid = price_paid + :p, status = 'active', auto_renew = :a WHERE id = :id"
                )->execute(['m' => $months, 'm2' => $months, 'p' => $preview['amount'], 'a' => $autoRenew ? 1 : 0, 'id' => $current->getId()]);
                return $current->getId();
            }
            if ($preview['mode'] === 'upgrade' && $current) {
                $this->db->prepare(
                    "UPDATE user_subscriptions SET status = 'expired', auto_renew = 0,
                       ends_at = GREATEST(NOW(), DATE_ADD(starts_at, INTERVAL 1 SECOND)) WHERE id = :id"
                )->execute(['id' => $current->getId()]);
            }
            $this->db->prepare(
                "INSERT INTO user_subscriptions (user_id, pack_id, duration_months, price_paid, status, auto_renew, starts_at, ends_at)
                 VALUES (:u, :p, :m, :paid, 'active', :a, NOW(), DATE_ADD(NOW(), INTERVAL :m2 MONTH))"
            )->execute(['u' => $userId, 'p' => $pack->getId(), 'm' => $months, 'paid' => $preview['amount'], 'a' => $autoRenew ? 1 : 0, 'm2' => $months]);
            return (int) $this->db->lastInsertId();
        };

        $result = (new PaymentService())->pay(
            $userId, 'subscription', $description, $preview['subtotal'], $preview['discount'], $payer, $after,
            ['sub_mode' => $preview['mode'], 'sub_months' => $months]
        );
        self::forgetCache($userId);
        return $result + ['preview' => $preview];
    }

    public function cancel(int $id, int $userId): bool
    {
        $s = $this->findOwned($id, $userId);
        if (!$s || !$s->isLive()) {
            return false;
        }
        $this->db->prepare("UPDATE user_subscriptions SET status = 'cancelled', auto_renew = 0 WHERE id = :id")->execute(['id' => $id]);
        return true;
    }

    public function resume(int $id, int $userId): bool
    {
        $s = $this->findOwned($id, $userId);
        if (!$s || !$s->isLive() || $s->getStatus() !== 'cancelled') {
            return false;
        }
        $this->db->prepare("UPDATE user_subscriptions SET status = 'active', auto_renew = 1 WHERE id = :id")->execute(['id' => $id]);
        return true;
    }

    public function setAutoRenew(int $id, int $userId, bool $on): bool
    {
        $s = $this->findOwned($id, $userId);
        if (!$s || !$s->isLive() || $s->getStatus() !== 'active') {
            return false;
        }
        $this->db->prepare('UPDATE user_subscriptions SET auto_renew = :a WHERE id = :id')->execute(['a' => $on ? 1 : 0, 'id' => $id]);
        return true;
    }

    public function deleteHistory(int $id, int $userId): bool
    {
        $s = $this->findOwned($id, $userId);
        if (!$s || $s->isLive()) {
            return false;
        }
        $this->db->prepare('DELETE FROM user_subscriptions WHERE id = :id AND user_id = :u')->execute(['id' => $id, 'u' => $userId]);
        return true;
    }

    public function refresh(int $userId): void
    {
        $q = $this->db->prepare(
            "SELECT * FROM user_subscriptions WHERE user_id = :u AND status IN ('active', 'cancelled') AND ends_at <= NOW()"
        );
        $q->execute(['u' => $userId]);
        foreach ($q->fetchAll() as $row) {
            $expire = $this->db->prepare("UPDATE user_subscriptions SET status = 'expired' WHERE id = :id");
            $within = (int) $this->db->query(
                'SELECT ends_at > DATE_SUB(NOW(), INTERVAL ' . self::RENEWAL_GRACE_DAYS . ' DAY) FROM user_subscriptions WHERE id = ' . (int) $row['id']
            )->fetchColumn();
            if ($row['status'] !== 'active' || !(int) $row['auto_renew'] || !$within) {
                $expire->execute(['id' => $row['id']]);
                continue;
            }
            $pack = $this->packs->find((int) $row['pack_id']);
            if (!$pack || !$pack->isActive() || $pack->isFree()) {
                $expire->execute(['id' => $row['id']]);
                continue;
            }
            $months = (int) $row['duration_months'] > 0 && isset(PackService::DURATIONS[(int) $row['duration_months']]) ? (int) $row['duration_months'] : 1;
            $quote = $this->packs->quote($pack, $months);
            $oldId = (int) $row['id'];
            $result = (new PaymentService())->pay(
                $userId, 'subscription', 'Auto-renewal ' . $pack->getName() . ' · ' . PackService::durationLabel($months),
                $quote['gross'], $quote['discount'], PayerInput::wallet(),
                function () use ($oldId, $pack, $months, $quote, $userId): int {
                    $this->db->prepare("UPDATE user_subscriptions SET status = 'expired', auto_renew = 0 WHERE id = :id")->execute(['id' => $oldId]);
                    $this->db->prepare(
                        "INSERT INTO user_subscriptions (user_id, pack_id, duration_months, price_paid, status, auto_renew, starts_at, ends_at)
                         VALUES (:u, :p, :m, :paid, 'active', 1, NOW(), DATE_ADD(NOW(), INTERVAL :m2 MONTH))"
                    )->execute(['u' => $userId, 'p' => $pack->getId(), 'm' => $months, 'paid' => $quote['total'], 'm2' => $months]);
                    return (int) $this->db->lastInsertId();
                },
                ['sub_mode' => 'new', 'sub_months' => $months]
            );
            if ($result['ok']) {
                flash('success', 'Your ' . $pack->getName() . ' pack was renewed automatically from your City Wallet.');
            } else {
                $expire->execute(['id' => $oldId]);
                flash('error', 'Automatic renewal of ' . $pack->getName() . ' failed because your wallet balance is too low. Top up your wallet and renew to keep your benefits.');
            }
        }
        self::forgetCache($userId);
    }

    public function outlook(UserSubscriptionModel $sub, WalletModel $wallet): array
    {
        $days = $sub->daysLeft();
        $pack = $this->packs->find($sub->getPackId());
        $months = isset(PackService::DURATIONS[$sub->getDurationMonths()]) ? $sub->getDurationMonths() : 1;
        $price = $pack ? $this->packs->quote($pack, $months)['total'] : 0.0;
        $soon = $days <= 7;
        $auto = $sub->isAutoRenew() && $sub->getStatus() === 'active';
        $missing = $auto ? max(0.0, round($price - $wallet->getBalance(), 3)) : 0.0;
        return ['soon' => $soon, 'days' => $days, 'auto' => $auto, 'price' => $price, 'missing' => $missing];
    }

    public function filters(string $search, string $status, int $packId): array
    {
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(u.username LIKE :s1 OR u.email LIKE :s2)';
            $params['s1'] = $params['s2'] = '%' . $search . '%';
        }
        if (in_array($status, UserSubscriptionModel::STATUSES, true)) {
            $where[] = 's.status = :st';
            $params['st'] = $status;
        }
        if ($packId > 0) {
            $where[] = 's.pack_id = :pk';
            $params['pk'] = $packId;
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function countAll(string $search, string $status, int $packId): int
    {
        [$where, $params] = $this->filters($search, $status, $packId);
        $q = $this->db->prepare(
            'SELECT COUNT(*) FROM user_subscriptions s JOIN users u ON u.id = s.user_id JOIN subscription_packs p ON p.id = s.pack_id' . $where
        );
        $q->execute($params);
        return (int) $q->fetchColumn();
    }

    public function listAll(string $search, string $status, int $packId, int $limit, int $offset): array
    {
        [$where, $params] = $this->filters($search, $status, $packId);
        $q = $this->db->prepare(self::SELECT . $where . ' ORDER BY s.id DESC LIMIT :l OFFSET :o');
        foreach ($params as $k => $v) {
            $q->bindValue(':' . $k, $v);
        }
        $q->bindValue(':l', $limit, PDO::PARAM_INT);
        $q->bindValue(':o', $offset, PDO::PARAM_INT);
        $q->execute();
        return array_map([UserSubscriptionModel::class, 'fromArray'], $q->fetchAll());
    }

    private function hasOtherLive(int $userId, int $exceptId): bool
    {
        $q = $this->db->prepare(
            "SELECT id FROM user_subscriptions WHERE user_id = :u AND id <> :id AND status IN ('active', 'cancelled') AND ends_at > NOW() LIMIT 1"
        );
        $q->execute(['u' => $userId, 'id' => $exceptId]);
        return (bool) $q->fetch();
    }

    public function validateAdmin(array $in, int $exceptId, bool $creating): array
    {
        $errors = [];
        if (positiveInt($in['user_id']) === 0) {
            $errors[] = 'Please choose a member.';
        } else {
            $q = $this->db->prepare('SELECT id FROM users WHERE id = :id');
            $q->execute(['id' => (int) $in['user_id']]);
            if (!$q->fetch()) {
                $errors[] = 'This member does not exist.';
            }
        }
        $pack = positiveInt($in['pack_id']) ? $this->packs->find((int) $in['pack_id']) : null;
        if (!$pack) {
            $errors[] = 'Please choose a pack.';
        }
        $errors[] = Validator::inList($in['status'], UserSubscriptionModel::STATUSES, 'status');
        if ($creating) {
            $errors[] = Validator::intRange($in['months'], 1, 36, 'Duration (months)');
        } else {
            $start = strtotime((string) $in['starts_at']);
            $end = strtotime((string) $in['ends_at']);
            if (!$end || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', (string) $in['ends_at'])) {
                $errors[] = 'End date is not valid.';
            } elseif ($start && $end <= $start) {
                $errors[] = 'The end date must be after the start date (' . substr((string) $in['starts_at'], 0, 16) . ').';
            }
        }
        $errors = Validator::collect(...$errors);
        if ($errors) {
            return $errors;
        }

        $nowDb = strtotime((string) $this->db->query('SELECT NOW()')->fetchColumn());
        $isLive = $in['status'] !== 'expired';
        if (!$creating && $isLive && strtotime((string) $in['ends_at']) <= $nowDb) {
            $errors[] = 'A running subscription must end in the future. Set the status to "expired" or pick a later date.';
        }
        if ($isLive && $this->hasOtherLive((int) $in['user_id'], $exceptId)) {
            $errors[] = 'This member already has a running subscription. A member can only have one at a time: end or edit it first.';
        }
        return $errors;
    }

    public function adminCreate(array $in): int
    {
        $this->db->prepare(
            "INSERT INTO user_subscriptions (user_id, pack_id, duration_months, price_paid, status, auto_renew, starts_at, ends_at)
             VALUES (:u, :p, :m, 0, :st, :a, NOW(), DATE_ADD(NOW(), INTERVAL :m2 MONTH))"
        )->execute([
            'u' => (int) $in['user_id'], 'p' => (int) $in['pack_id'], 'm' => (int) $in['months'], 'st' => $in['status'],
            'a' => !empty($in['auto_renew']) ? 1 : 0, 'm2' => (int) $in['months'],
        ]);
        self::forgetCache((int) $in['user_id']);
        return (int) $this->db->lastInsertId();
    }

    public function adminUpdate(int $id, array $in): void
    {
        $this->db->prepare(
            'UPDATE user_subscriptions SET user_id = :u, pack_id = :p, status = :st, auto_renew = :a, ends_at = :e WHERE id = :id'
        )->execute([
            'u' => (int) $in['user_id'], 'p' => (int) $in['pack_id'], 'st' => $in['status'],
            'a' => !empty($in['auto_renew']) ? 1 : 0, 'e' => str_replace('T', ' ', $in['ends_at']) . ':00', 'id' => $id,
        ]);
        self::forgetCache((int) $in['user_id']);
    }

    public function adminDelete(int $id): void
    {
        $this->db->prepare('DELETE FROM user_subscriptions WHERE id = :id')->execute(['id' => $id]);
        self::$packCache = [];
    }
}
