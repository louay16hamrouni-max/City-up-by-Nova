<?php
declare(strict_types=1);

final class PaymentMethodService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public static function detectBrand(string $number): string
    {
        if (preg_match('/^4/', $number)) {
            return 'visa';
        }
        if (preg_match('/^(5[1-5]|222[1-9]|22[3-9]\d|2[3-6]\d\d|27[01]\d|2720)/', $number)) {
            return 'mastercard';
        }
        if (preg_match('/^3[47]/', $number)) {
            return 'amex';
        }
        return 'card';
    }

    public static function luhn(string $number): bool
    {
        if (!preg_match('/^\d{13,19}$/', $number)) {
            return false;
        }
        $sum = 0;
        $alt = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $d = (int) $number[$i];
            if ($alt) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $alt = !$alt;
        }
        return $sum % 10 === 0;
    }

    public static function parseExpiry(string $value): ?array
    {
        if (!preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/', trim($value), $m)) {
            return null;
        }
        return [(int) $m[1], 2000 + (int) $m[2]];
    }

    public static function validateHolder(string $holder): ?string
    {
        if ($holder === '') {
            return 'Cardholder name is required.';
        }
        return preg_match('/^\p{L}[\p{L} .\'\-]{1,79}$/u', $holder) === 1
            ? null
            : 'Cardholder name may only contain letters, spaces, apostrophes, dots and dashes (2 to 80 characters).';
    }

    public static function validateExpiry(string $value): array
    {
        $parsed = self::parseExpiry($value);
        if ($parsed === null) {
            return ['Expiry date must be in MM/YY format.', null];
        }
        [$month, $year] = $parsed;
        $nowYear = (int) date('Y');
        $nowMonth = (int) date('n');
        if ($year < $nowYear || ($year === $nowYear && $month < $nowMonth)) {
            return ['This card has expired.', null];
        }
        if ($year > $nowYear + 15) {
            return ['Expiry year is too far in the future.', null];
        }
        return [null, $parsed];
    }

    public static function validateCvv(string $cvv, string $brand): ?string
    {
        $len = $brand === 'amex' ? 4 : 3;
        return preg_match('/^\d{' . $len . '}$/', $cvv) === 1 ? null : 'Security code (CVV) must be ' . $len . ' digits.';
    }

    public static function validateNumber(string $number): ?string
    {
        if ($number === '') {
            return 'Card number is required.';
        }
        if (!self::luhn($number)) {
            return 'This card number is not valid. Please check the digits.';
        }
        if (self::detectBrand($number) === 'amex' && strlen($number) !== 15) {
            return 'An American Express number has 15 digits.';
        }
        return null;
    }

    public function listFor(int $userId): array
    {
        $q = $this->db->prepare('SELECT * FROM payment_methods WHERE user_id = :u ORDER BY is_default DESC, id DESC');
        $q->execute(['u' => $userId]);
        return array_map([PaymentMethodModel::class, 'fromArray'], $q->fetchAll());
    }

    public function find(int $id, int $userId): ?PaymentMethodModel
    {
        $q = $this->db->prepare('SELECT * FROM payment_methods WHERE id = :id AND user_id = :u LIMIT 1');
        $q->execute(['id' => $id, 'u' => $userId]);
        $row = $q->fetch();
        return $row ? PaymentMethodModel::fromArray($row) : null;
    }

    public function countFor(int $userId): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM payment_methods WHERE user_id = :u');
        $q->execute(['u' => $userId]);
        return (int) $q->fetchColumn();
    }

    public static function validateCard(string $number, string $holder, string $expiry): array
    {
        [$expiryError] = self::validateExpiry($expiry);
        return Validator::collect(self::validateNumber($number), self::validateHolder($holder), $expiryError);
    }

    public function add(int $userId, string $number, string $holder, string $expiry, int $maxCards, bool $makeDefault = false): array
    {
        $errors = self::validateCard($number, $holder, $expiry);
        if ($errors) {
            return [$errors, 0];
        }
        $parsed = self::parseExpiry($expiry);
        if ($this->countFor($userId) >= $maxCards) {
            return [['You have reached the limit of ' . $maxCards . ' saved cards for your pack. Remove a card or upgrade your pack.'], 0];
        }
        $brand = self::detectBrand($number);
        $last4 = substr($number, -4);
        $q = $this->db->prepare(
            'SELECT id FROM payment_methods WHERE user_id = :u AND brand = :b AND last4 = :l AND exp_month = :m AND exp_year = :y LIMIT 1'
        );
        $q->execute(['u' => $userId, 'b' => $brand, 'l' => $last4, 'm' => $parsed[0], 'y' => $parsed[1]]);
        if ($q->fetch()) {
            return [['This card is already saved in your account.'], 0];
        }
        $isFirst = $this->countFor($userId) === 0;
        $this->db->prepare(
            'INSERT INTO payment_methods (user_id, brand, holder_name, last4, exp_month, exp_year, is_default)
             VALUES (:u, :b, :h, :l, :m, :y, :d)'
        )->execute([
            'u' => $userId, 'b' => $brand, 'h' => mb_strtoupper($holder), 'l' => $last4,
            'm' => $parsed[0], 'y' => $parsed[1], 'd' => ($isFirst || $makeDefault) ? 1 : 0,
        ]);
        $id = (int) $this->db->lastInsertId();
        if (!$isFirst && $makeDefault) {
            $this->setDefault($id, $userId);
        }
        return [[], $id];
    }

    public function update(int $id, int $userId, string $holder, string $expiry): array
    {
        [$expiryError, $parsed] = self::validateExpiry($expiry);
        $errors = Validator::collect(self::validateHolder($holder), $expiryError);
        if ($errors) {
            return $errors;
        }
        $card = $this->find($id, $userId);
        if (!$card) {
            return ['Card not found.'];
        }
        $q = $this->db->prepare(
            'SELECT id FROM payment_methods WHERE user_id = :u AND brand = :b AND last4 = :l AND exp_month = :m AND exp_year = :y AND id <> :id LIMIT 1'
        );
        $q->execute(['u' => $userId, 'b' => $card->getBrand(), 'l' => $card->getLast4(), 'm' => $parsed[0], 'y' => $parsed[1], 'id' => $id]);
        if ($q->fetch()) {
            return ['Another saved card already has these details.'];
        }
        $this->db->prepare('UPDATE payment_methods SET holder_name = :h, exp_month = :m, exp_year = :y WHERE id = :id AND user_id = :u')
            ->execute(['h' => mb_strtoupper($holder), 'm' => $parsed[0], 'y' => $parsed[1], 'id' => $id, 'u' => $userId]);
        return [];
    }

    public function setDefault(int $id, int $userId): bool
    {
        if (!$this->find($id, $userId)) {
            return false;
        }
        $this->db->beginTransaction();
        $this->db->prepare('UPDATE payment_methods SET is_default = 0 WHERE user_id = :u')->execute(['u' => $userId]);
        $this->db->prepare('UPDATE payment_methods SET is_default = 1 WHERE id = :id AND user_id = :u')->execute(['id' => $id, 'u' => $userId]);
        $this->db->commit();
        return true;
    }

    public function delete(int $id, int $userId): bool
    {
        $card = $this->find($id, $userId);
        if (!$card) {
            return false;
        }
        $this->db->prepare('DELETE FROM payment_methods WHERE id = :id AND user_id = :u')->execute(['id' => $id, 'u' => $userId]);
        if ($card->isDefault()) {
            $this->db->prepare(
                'UPDATE payment_methods SET is_default = 1 WHERE user_id = :u ORDER BY id DESC LIMIT 1'
            )->execute(['u' => $userId]);
        }
        return true;
    }
}
