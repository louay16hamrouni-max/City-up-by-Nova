<?php
declare(strict_types=1);

final class Validator
{
    public const USERNAME_PATTERN = '/^[A-Za-z0-9_-]{3,50}$/D';

    public static function username(string $v): ?string
    {
        if ($v === '') {
            return 'Username is required.';
        }
        return preg_match(self::USERNAME_PATTERN, $v) === 1
            ? null
            : 'Username must be 3 to 50 characters (letters, digits, _ or -).';
    }

    public static function email(string $v): ?string
    {
        if ($v === '') {
            return 'Email is required.';
        }
        if (strlen($v) > 150 || !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address (max. 150 characters).';
        }
        return null;
    }

    public static function password(string $v): ?string
    {
        if ($v === '') {
            return 'Password is required.';
        }
        if (strlen($v) < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (strlen($v) > 72) {
            return 'Password must not exceed 72 characters.';
        }
        if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) {
            return 'Password must contain at least one letter and one digit.';
        }
        return null;
    }

    public static function passwordConfirm(string $password, string $confirm): ?string
    {
        return hash_equals($password, $confirm) ? null : 'Passwords do not match.';
    }

    public static function text(string $v, string $label, int $min, int $max): ?string
    {
        $len = mb_strlen($v);
        if ($len < $min) {
            return $min <= 1 ? "$label is required." : "$label must be at least $min characters long.";
        }
        if ($len > $max) {
            return "$label must not exceed $max characters.";
        }
        return null;
    }

    public static function inList(string $v, array $allowed, string $label): ?string
    {
        return in_array($v, $allowed, true) ? null : "Invalid value for $label.";
    }

    public static function intRange(mixed $v, int $min, int $max, string $label): ?string
    {
        $i = filter_var($v, FILTER_VALIDATE_INT);
        return ($i !== false && $i >= $min && $i <= $max) ? null : "$label must be between $min and $max.";
    }

    public static function collect(?string ...$errors): array
    {
        return array_values(array_filter($errors, static fn(?string $e): bool => $e !== null));
    }
}
