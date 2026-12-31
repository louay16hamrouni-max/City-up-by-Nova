<?php
declare(strict_types=1);

final class PackService
{
    public const DURATIONS = [1 => 0, 3 => 10, 12 => 25];

    private const SELECT =
        "SELECT p.*, (SELECT COUNT(*) FROM user_subscriptions s
                      WHERE s.pack_id = p.id AND s.status <> 'expired' AND s.ends_at > NOW()) AS subscriber_count
         FROM subscription_packs p";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public static function durationLabel(int $months): string
    {
        return $months === 12 ? '1 year' : $months . ' month' . ($months > 1 ? 's' : '');
    }

    public function all(bool $onlyActive = false, string $search = '', string $state = ''): array
    {
        $where = [];
        $params = [];
        if ($onlyActive) {
            $where[] = 'p.is_active = 1';
        }
        if ($search !== '') {
            $where[] = '(p.name LIKE :s1 OR p.code LIKE :s2)';
            $params['s1'] = $params['s2'] = '%' . $search . '%';
        }
        if ($state === 'active' || $state === 'archived') {
            $where[] = 'p.is_active = :st';
            $params['st'] = $state === 'active' ? 1 : 0;
        }
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.tier_rank, p.id';
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return array_map([SubscriptionPackModel::class, 'fromArray'], $q->fetchAll());
    }

    public function find(int $id): ?SubscriptionPackModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE p.id = :id LIMIT 1');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        return $row ? SubscriptionPackModel::fromArray($row) : null;
    }

    public function baseline(): SubscriptionPackModel
    {
        $q = $this->db->query(self::SELECT . ' WHERE p.is_active = 1 AND p.price_monthly = 0 ORDER BY p.tier_rank, p.id LIMIT 1');
        $row = $q->fetch();
        if ($row) {
            return SubscriptionPackModel::fromArray($row);
        }
        $fallback = new SubscriptionPackModel();
        $fallback->setName('Explorer');
        $fallback->setCode('explorer');
        $fallback->setIcon('fa-compass');
        return $fallback;
    }

    public function quote(SubscriptionPackModel $pack, int $months): array
    {
        $percent = self::DURATIONS[$months] ?? 0;
        $gross = round($pack->getPriceMonthly() * $months, 3);
        $discount = round($gross * $percent / 100, 3);
        $total = round($gross - $discount, 3);
        return [
            'months' => $months, 'gross' => $gross, 'percent' => $percent, 'discount' => $discount,
            'total' => $total, 'perMonth' => $months > 0 ? round($total / $months, 3) : 0.0,
        ];
    }

    public function validate(array $in, int $exceptId): array
    {
        $errors = [];
        $code = $in['code'];
        if ($code === '' || !preg_match('/^[a-z0-9_-]{2,30}$/D', $code)) {
            $errors[] = 'Code must be 2 to 30 characters: lowercase letters, digits, _ or -.';
        } elseif ($this->codeTaken($code, $exceptId)) {
            $errors[] = 'This pack code is already used.';
        }
        $errors[] = Validator::text($in['name'], 'Name', 2, 60);
        $errors[] = Validator::text($in['tagline'], 'Tagline', 0, 140);
        $errors[] = Validator::text($in['perks'], 'Perks', 0, 800);
        $errors[] = Validator::intRange($in['tier_rank'], 1, 10, 'Tier rank');
        $errors[] = Validator::intRange($in['ride_discount_percent'], 0, 50, 'Ride discount');
        $errors[] = Validator::intRange($in['hotel_discount_percent'], 0, 50, 'Hotel discount');
        $errors[] = Validator::intRange($in['points_multiplier'], 1, 10, 'Points multiplier');
        $errors[] = Validator::intRange($in['max_cards'], 1, 10, 'Saved cards limit');
        $errors[] = $this->decimal($in['price_monthly'], 0, 1000, 'Monthly price');
        $errors[] = $this->decimal($in['cashback_percent'], 0, 20, 'Cashback');
        $errors[] = $this->decimal($in['topup_limit'], 10, 10000, 'Top-up limit');
        $errors[] = $this->decimal($in['daily_limit'], 50, 20000, 'Daily spending limit');
        $errors[] = Validator::inList($in['icon'], SubscriptionPackModel::ICONS, 'icon');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $in['accent'])) {
            $errors[] = 'Accent colour must be a hex value such as #1667e8.';
        }
        $errors = Validator::collect(...$errors);
        if ($errors) {
            return $errors;
        }

        $price = (float) $in['price_monthly'];
        $rank = (int) $in['tier_rank'];
        if ($price == 0.0 && (float) $in['cashback_percent'] > 0) {
            $errors[] = 'A free pack cannot give cashback.';
        }
        foreach ($this->all() as $other) {
            if ($other->getId() === $exceptId) {
                continue;
            }
            if ($other->getTierRank() === $rank) {
                $errors[] = 'Tier rank ' . $rank . ' is already used by "' . $other->getName() . '".';
            } elseif ($other->getTierRank() < $rank && $other->getPriceMonthly() > $price) {
                $errors[] = '"' . $other->getName() . '" has a lower rank but costs more: a higher tier must not be cheaper.';
            } elseif ($other->getTierRank() > $rank && $other->getPriceMonthly() < $price) {
                $errors[] = '"' . $other->getName() . '" has a higher rank but costs less: a higher tier must not be cheaper.';
            }
        }
        return array_values(array_unique($errors));
    }

    private function decimal(string $v, float $min, float $max, string $label): ?string
    {
        if (!preg_match('/^\d{1,5}(\.\d{1,3})?$/D', $v)) {
            return $label . ' must be a number with at most 3 decimals.';
        }
        return ((float) $v >= $min && (float) $v <= $max) ? null : $label . ' must be between ' . $min . ' and ' . $max . '.';
    }

    private function codeTaken(string $code, int $exceptId): bool
    {
        $q = $this->db->prepare('SELECT id FROM subscription_packs WHERE code = :c AND id <> :id LIMIT 1');
        $q->execute(['c' => $code, 'id' => $exceptId]);
        return (bool) $q->fetch();
    }

    private function params(array $in): array
    {
        return [
            'code' => $in['code'], 'name' => $in['name'], 'tagline' => $in['tagline'],
            'rank' => (int) $in['tier_rank'], 'price' => round((float) $in['price_monthly'], 3),
            'cb' => round((float) $in['cashback_percent'], 1), 'ride' => (int) $in['ride_discount_percent'],
            'hotel' => (int) $in['hotel_discount_percent'], 'pts' => (int) $in['points_multiplier'],
            'cards' => (int) $in['max_cards'], 'topup' => round((float) $in['topup_limit'], 3), 'daily' => round((float) $in['daily_limit'], 3),
            'perks' => $in['perks'], 'accent' => strtolower($in['accent']), 'icon' => $in['icon'],
            'feat' => !empty($in['is_featured']) ? 1 : 0, 'act' => !empty($in['is_active']) ? 1 : 0,
        ];
    }

    public function create(array $in): int
    {
        $this->db->beginTransaction();
        if (!empty($in['is_featured'])) {
            $this->db->exec('UPDATE subscription_packs SET is_featured = 0');
        }
        $this->db->prepare(
            'INSERT INTO subscription_packs (code, name, tagline, tier_rank, price_monthly, cashback_percent, ride_discount_percent,
              hotel_discount_percent, points_multiplier, max_cards, topup_limit, daily_limit, perks, accent, icon, is_featured, is_active)
             VALUES (:code, :name, :tagline, :rank, :price, :cb, :ride, :hotel, :pts, :cards, :topup, :daily, :perks, :accent, :icon, :feat, :act)'
        )->execute($this->params($in));
        $id = (int) $this->db->lastInsertId();
        $this->db->commit();
        return $id;
    }

    public function update(int $id, array $in): void
    {
        $this->db->beginTransaction();
        if (!empty($in['is_featured'])) {
            $this->db->prepare('UPDATE subscription_packs SET is_featured = 0 WHERE id <> :id')->execute(['id' => $id]);
        }
        $this->db->prepare(
            'UPDATE subscription_packs SET code = :code, name = :name, tagline = :tagline, tier_rank = :rank, price_monthly = :price,
              cashback_percent = :cb, ride_discount_percent = :ride, hotel_discount_percent = :hotel, points_multiplier = :pts,
              max_cards = :cards, topup_limit = :topup, daily_limit = :daily, perks = :perks, accent = :accent, icon = :icon,
              is_featured = :feat, is_active = :act WHERE id = :id'
        )->execute($this->params($in) + ['id' => $id]);
        $this->db->commit();
    }

    public function isLastFreeBaseline(SubscriptionPackModel $pack): bool
    {
        if (!$pack->isFree() || !$pack->isActive()) {
            return false;
        }
        $q = $this->db->prepare('SELECT COUNT(*) FROM subscription_packs WHERE is_active = 1 AND price_monthly = 0 AND id <> :id');
        $q->execute(['id' => $pack->getId()]);
        return (int) $q->fetchColumn() === 0;
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->prepare('UPDATE subscription_packs SET is_active = :a WHERE id = :id')->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }

    public function subscriptionCount(int $id): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM user_subscriptions WHERE pack_id = :id');
        $q->execute(['id' => $id]);
        return (int) $q->fetchColumn();
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM subscription_packs WHERE id = :id')->execute(['id' => $id]);
    }

    public function seedDefaults(): void
    {
        if ((int) $this->db->query('SELECT COUNT(*) FROM subscription_packs')->fetchColumn() > 0) {
            return;
        }
        $defaults = [
            ['explorer', 'Explorer', 'Discover the city for free', 1, '0', '0', 0, 0, 1, 2, '200', '300',
                "Reviews, favourites and personalised suggestions\nPay taxis, cars and hotels from one wallet", '#5b7aa6', 'fa-compass', 0],
            ['plus', 'Plus', 'Small savings on every trip', 2, '9.900', '1', 5, 3, 2, 4, '500', '800',
                "Plus badge next to your name\nPriority e-mail support", '#1f8fe0', 'fa-bolt', 0],
            ['premium', 'Premium', 'The sweet spot for regular city life', 3, '24.900', '3', 10, 8, 3, 6, '1000', '2000',
                "Premium badge next to your name\nPriority support, answered within 24 hours\nFast track to Gold and Platinum levels", '#7b4fd6', 'fa-gem', 1],
            ['elite', 'Elite', 'Everything City Up has to offer', 4, '49.900', '5', 15, 12, 5, 10, '3000', '6000',
                "Elite crown badge next to your name\nDedicated concierge support\nBest rates on every ride, stay and booking", '#e29a00', 'fa-crown', 0],
        ];
        $insert = $this->db->prepare(
            'INSERT INTO subscription_packs (code, name, tagline, tier_rank, price_monthly, cashback_percent, ride_discount_percent,
              hotel_discount_percent, points_multiplier, max_cards, topup_limit, daily_limit, perks, accent, icon, is_featured)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($defaults as $row) {
            $insert->execute($row);
        }
    }
}
