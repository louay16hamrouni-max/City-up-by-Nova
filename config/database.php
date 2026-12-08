<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    private const OPTIONS = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    private static function settings(): array
    {
        return config('db');
    }

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $c = self::settings();
            $dsn = 'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';dbname=' . $c['name'] . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], self::OPTIONS);
        }
        return self::$pdo;
    }

    public static function getServerConnexion(): PDO
    {
        $c = self::settings();
        $dsn = 'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';charset=utf8mb4';
        return new PDO($dsn, $c['user'], $c['pass'], self::OPTIONS);
    }

    public static function databaseName(): string
    {
        return self::settings()['name'];
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }
}
