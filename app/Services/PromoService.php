<?php
declare(strict_types=1);

final class PromoService
{
    public const CODE_PATTERN = '/^[A-Z0-9_-]{3,30}$/D';
    public const CHECKS_PER_MINUTE = 10;

    private const SELECT =
        'SELECT c.*, (SELECT COUNT(*) FROM promo_redemptions r WHERE r.promo_id = c.id) AS used_count FROM promo_codes c';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public static function normalize(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function find(int $id): ?PromoModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE c.id = :id LIMIT 1');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        return $row ? PromoModel::fromArray($row) : null;
    }

    public function findByCode(string $code): ?PromoModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE c.code = :c LIMIT 1');
        $q->execute(['c' => self::normalize($code)]);
        $row = $q->fetch();
        return $row ? PromoModel::fromArray($row) : null;
    }

    public function all(string $search = '', string $state = ''): array
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = ' WHERE (c.code LIKE :s1 OR c.label LIKE :s2)';
            $params['s1'] = $params['s2'] = '%' . $search . '%';
        }
        $q = $this->db->prepare(self::SELECT . $where . ' ORDER BY c.id DESC');
        $q->execute($params);
        $list = array_map([PromoModel::class, 'fromArray'], $q->fetchAll());
        if ($state !== '') {
            $list = array_values(array_filter($list, static fn(PromoModel $p): bool => $p->state() === $state));
        }
        return $list;
    }

    public function evaluate(string $code, int $userId, string $purpose, float $amount): array
    {
        $code = self::normalize($code);
        $fail = static fn(string $m): array => ['ok' => false, 'message' => $m, 'off' => 0.0, 'promo' => null];
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            return $fail('A promo code has 3 to 30 characters: letters, digits, _ or -.');
        }
        $promo = $this->findByCode($code);
        if (!$promo) {
            return $fail('This promo code does not exist.');
        }
        switch ($promo->state()) {
            case 'archived':
                return $fail('This promo code is no longer available.');
            case 'scheduled':
                return $fail('This promo code is not active yet.');
            case 'expired':
                return $fail('This promo code has expired.');
            case 'exhausted':
                return $fail('This promo code has reached its usage limit.');
        }
        if (!$promo->appliesToPurpose($purpose)) {
            return $fail('This code is valid for: ' . strtolower($promo->scopeLabel()) . '.');
        }
        if ($amount < $promo->getMinAmount()) {
            return $fail('This code needs an order of at least ' . money($promo->getMinAmount()) . '.');
        }
        $q = $this->db->prepare('SELECT 1 FROM promo_redemptions WHERE promo_id = :p AND user_id = :u');
        $q->execute(['p' => $promo->getId(), 'u' => $userId]);
        if ($q->fetch()) {
            return $fail('You have already used this promo code.');
        }
        $off = $promo->getDiscountType() === 'percent'
            ? round($amount * $promo->getValue() / 100, 3)
            : min($promo->getValue(), $amount);
        $off = round(min($off, $amount), 3);
        return ['ok' => true, 'message' => $promo->getLabel() . ': −' . money($off), 'off' => $off, 'promo' => $promo];
    }

    public function throttled(): bool
    {
        $now = time();
        $hits = array_filter((array) ($_SESSION['promo_checks'] ?? []), static fn(int $t): bool => $t > $now - 60);
        if (count($hits) >= self::CHECKS_PER_MINUTE) {
            $_SESSION['promo_checks'] = $hits;
            return true;
        }
        $hits[] = $now;
        $_SESSION['promo_checks'] = array_values($hits);
        return false;
    }

    public function redeem(PromoModel $promo, int $userId, int $paymentId, float $off): void
    {
        $this->db->prepare(
            'INSERT INTO promo_redemptions (promo_id, user_id, payment_id, amount_off) VALUES (:p, :u, :pay, :o)'
        )->execute(['p' => $promo->getId(), 'u' => $userId, 'pay' => $paymentId, 'o' => $off]);
    }

    public function release(int $paymentId): void
    {
        $this->db->prepare('DELETE FROM promo_redemptions WHERE payment_id = :p')->execute(['p' => $paymentId]);
    }

    public function redemptionCount(int $id): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM promo_redemptions WHERE promo_id = :id');
        $q->execute(['id' => $id]);
        return (int) $q->fetchColumn();
    }

    public function validate(array $in, int $exceptId): array
    {
        $errors = [];
        $code = self::normalize($in['code']);
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            $errors[] = 'Code must be 3 to 30 characters: letters, digits, _ or -.';
        } else {
            $q = $this->db->prepare('SELECT id FROM promo_codes WHERE code = :c AND id <> :id LIMIT 1');
            $q->execute(['c' => $code, 'id' => $exceptId]);
            if ($q->fetch()) {
                $errors[] = 'This promo code already exists.';
            }
        }
        $errors[] = Validator::text($in['label'], 'Label', 3, 80);
        $errors[] = Validator::inList($in['discount_type'], array_keys(PromoModel::TYPES), 'discount type');
        $errors[] = Validator::inList($in['applies_to'], array_keys(PromoModel::SCOPES), 'scope');
        if (!preg_match('/^\d{1,5}(\.\d{1,3})?$/D', $in['value']) || (float) $in['value'] <= 0) {
            $errors[] = 'Value must be a positive number with at most 3 decimals.';
        } elseif ($in['discount_type'] === 'percent' && (float) $in['value'] > 90) {
            $errors[] = 'A percentage promo cannot exceed 90%.';
        } elseif ($in['discount_type'] === 'fixed' && (float) $in['value'] > 500) {
            $errors[] = 'A fixed promo cannot exceed 500 TND.';
        }
        if (!preg_match('/^\d{1,5}(\.\d{1,3})?$/D', $in['min_amount'])) {
            $errors[] = 'Minimum order must be a number (0 for no minimum).';
        }
        $errors[] = Validator::intRange($in['max_uses'], 0, 100000, 'Maximum uses');
        $start = $in['starts_at'] !== '' ? strtotime($in['starts_at']) : null;
        $end = $in['ends_at'] !== '' ? strtotime($in['ends_at']) : null;
        if ($in['starts_at'] !== '' && (!$start || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $in['starts_at']))) {
            $errors[] = 'Start date is not valid.';
        }
        if ($in['ends_at'] !== '' && (!$end || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $in['ends_at']))) {
            $errors[] = 'End date is not valid.';
        }
        if ($start && $end && $end <= $start) {
            $errors[] = 'The end date must be after the start date.';
        }
        return Validator::collect(...$errors);
    }

    private function dbDate(string $v): ?string
    {
        return $v === '' ? null : str_replace('T', ' ', $v) . ':00';
    }

    private function params(array $in): array
    {
        return [
            'code' => self::normalize($in['code']), 'label' => $in['label'], 'type' => $in['discount_type'],
            'value' => round((float) $in['value'], 3), 'min' => round((float) $in['min_amount'], 3), 'max' => (int) $in['max_uses'],
            'scope' => $in['applies_to'], 'start' => $this->dbDate($in['starts_at']), 'end' => $this->dbDate($in['ends_at']),
            'act' => !empty($in['is_active']) ? 1 : 0,
        ];
    }

    public function create(array $in): int
    {
        $this->db->prepare(
            'INSERT INTO promo_codes (code, label, discount_type, value, min_amount, max_uses, applies_to, starts_at, ends_at, is_active)
             VALUES (:code, :label, :type, :value, :min, :max, :scope, :start, :end, :act)'
        )->execute($this->params($in));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $in): void
    {
        $this->db->prepare(
            'UPDATE promo_codes SET code = :code, label = :label, discount_type = :type, value = :value, min_amount = :min,
              max_uses = :max, applies_to = :scope, starts_at = :start, ends_at = :end, is_active = :act WHERE id = :id'
        )->execute($this->params($in) + ['id' => $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->prepare('UPDATE promo_codes SET is_active = :a WHERE id = :id')->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM promo_codes WHERE id = :id')->execute(['id' => $id]);
    }

    public function seedDefaults(): void
    {
        if ((int) $this->db->query('SELECT COUNT(*) FROM promo_codes')->fetchColumn() > 0) {
            return;
        }
        $rows = [
            ['WELCOME10', 'Welcome offer: 10% off', 'percent', '10', '0', 0, 'all', 1],
            ['RIDE5', '5 TND off a ride of 20 TND or more', 'fixed', '5', '20', 500, 'rides', 1],
            ['SUMMER20', 'Summer stays: 20% off', 'percent', '20', '100', 200, 'stays', 0],
        ];
        $q = $this->db->prepare(
            'INSERT INTO promo_codes (code, label, discount_type, value, min_amount, max_uses, applies_to, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rows as $r) {
            $q->execute($r);
        }
    }
}
