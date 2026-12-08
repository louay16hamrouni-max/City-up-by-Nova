<?php
declare(strict_types=1);

final class Installer
{
    private const SCHEMA_VERSION = '2026.12.9-business-mall-v1';

    public static function ensure(): void
    {
        if (($_SESSION['_schema_ok'] ?? null) === self::SCHEMA_VERSION) {
            return;
        }

        try {
            $pdo = Database::getConnexion();
        } catch (PDOException $e) {
            if (!self::isUnknownDatabase($e)) {
                throw $e;
            }
            self::createDatabase();
            Database::reset();
            $pdo = Database::getConnexion();
        }

        self::createTables($pdo);
        self::upgradeUsersTable($pdo);
        foreach (['businesses' => ['owner_id' => 'INT NULL'], 'business_categories' => ['owner_id' => 'INT NULL'], 'business_settings' => ['reservation_type' => 'VARCHAR(20) NULL', 'adult_price' => 'INT NOT NULL DEFAULT 15000', 'child_price' => 'INT NOT NULL DEFAULT 10000'], 'business_bookings' => ['reservation_type' => 'VARCHAR(20) NULL', 'adult_price' => 'INT NULL', 'child_price' => 'INT NULL', 'seating' => 'VARCHAR(20) NULL', 'special_requests' => 'VARCHAR(500) NULL', 'adult_count' => 'INT NULL', 'child_count' => 'INT NULL', 'total_millimes' => 'INT NULL'], 'review_targets' => ['created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'], 'reviews' => ['created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP', 'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP']] as $table => $columns) {
            foreach ($columns as $column => $definition) {
                $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
                $check->execute([$table, $column]);
                if (!(int) $check->fetchColumn()) $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            }
        }
        // Existing records remain unowned and manageable by administrators.
        foreach (['businesses'=>'fk_business_owner','business_categories'=>'fk_business_category_owner'] as $table=>$constraint) {
            $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_NAME=?');
            $check->execute([$table,$constraint]);
            if (!(int)$check->fetchColumn()) $pdo->exec("ALTER TABLE `$table` ADD CONSTRAINT `$constraint` FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL");
        }
        self::seedAccounts($pdo);
        (new PackService())->seedDefaults();

        $_SESSION['_schema_ok'] = self::SCHEMA_VERSION;
    }

    public static function isUnknownDatabase(PDOException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1049 || str_contains($e->getMessage(), '[1049]');
    }

    public static function isServerDown(PDOException $e): bool
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        return in_array($code, [2002, 2003, 2006], true)
            || str_contains($e->getMessage(), '[2002]')
            || str_contains($e->getMessage(), '[2003]');
    }

    private static function createDatabase(): void
    {
        $name = Database::databaseName();
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $name)) {
            throw new RuntimeException('Invalid database name in configuration.');
        }
        $server = Database::getServerConnexion();
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    private static function createTables(PDO $pdo): void
    {
        $q = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
        );
        $q->execute(['t' => 'review_targets']);
        $catalogueExisted = (int) $q->fetchColumn() > 0;

        $seeds = [];
        foreach (self::statements(__DIR__ . '/../../database/cityup.sql') as $statement) {
            if (preg_match('/^INSERT\b/i', $statement)) {
                $seeds[] = $statement;
                continue;
            }
            $pdo->exec($statement);
        }

        if (!$catalogueExisted) {
            foreach ($seeds as $seed) {
                $pdo->exec($seed);
            }
        }

        $modules = glob(__DIR__ . '/../../database/modules/*.sql') ?: [];
        sort($modules);
        foreach ($modules as $file) {
            $mobilitySeed = null;
            if (basename($file) === '04_mobility.sql') $mobilitySeed = 'transports';
            if (basename($file) === '05_mobility_features.sql') $mobilitySeed = 'mobility_alerts';
            $alreadyInstalled = false;
            if ($mobilitySeed !== null) {
                $q->execute(['t' => $mobilitySeed]);
                $alreadyInstalled = (int) $q->fetchColumn() > 0;
            }
            foreach (self::statements($file) as $statement) {
                if ($alreadyInstalled && preg_match('/^INSERT\b/i', $statement)) continue;
                $pdo->exec($statement);
            }
        }
    }

    private static function statements(string $file): array
    {
        $sql = (string) file_get_contents($file);
        $lines = array_filter(
            preg_split('/\R/', $sql) ?: [],
            static fn(string $l): bool => !str_starts_with(ltrim($l), '--')
        );
        $statements = [];
        foreach (explode(';', implode("\n", $lines)) as $statement) {
            $statement = trim($statement);
            if ($statement === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            $statements[] = $statement;
        }
        return $statements;
    }

    private static function upgradeUsersTable(PDO $pdo): void
    {
        $columns = [];
        $q = $pdo->prepare(
            'SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
        );
        $q->execute(['t' => 'users']);
        foreach ($q->fetchAll() as $row) {
            $columns[$row['COLUMN_NAME']] = (string) $row['COLUMN_TYPE'];
        }

        if (!str_contains($columns['role'] ?? '', 'moderator')) {
            $pdo->exec("ALTER TABLE users MODIFY role ENUM('user','moderator','admin') NOT NULL DEFAULT 'user'");
        }
        if (!isset($columns['status'])) {
            $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('active','blocked') NOT NULL DEFAULT 'active' AFTER role");
        }
        if (!isset($columns['last_login_at'])) {
            $pdo->exec('ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL AFTER status');
        }
        if (!isset($columns['updated_at'])) {
            $pdo->exec('ALTER TABLE users ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
        }
    }

    private static function seedAccounts(PDO $pdo): void
    {
        $users  = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($users > 0 && $admins > 0) {
            return;
        }

        $insert = $pdo->prepare(
            'INSERT IGNORE INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)'
        );
        foreach ((array) config('seed_accounts', []) as $account) {
            if ($users > 0 && $account['role'] !== 'admin') {
                continue;
            }
            $insert->execute([
                'username' => $account['username'],
                'email'    => $account['email'],
                'password' => password_hash($account['password'], PASSWORD_DEFAULT),
                'role'     => $account['role'],
            ]);
        }
    }

    public static function usesDefaultPassword(string $email, string $hash): bool
    {
        foreach ((array) config('seed_accounts', []) as $account) {
            if (strcasecmp($account['email'], $email) === 0 && password_verify($account['password'], $hash)) {
                return true;
            }
        }
        return false;
    }
}
