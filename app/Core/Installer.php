<?php
declare(strict_types=1);

final class Installer
{
    private const SCHEMA_VERSION = '2026.12.31-review-moderator-v2';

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
        foreach (['businesses' => ['owner_id' => 'INT NULL'], 'business_categories' => ['owner_id' => 'INT NULL'], 'business_settings' => ['reservation_type' => 'VARCHAR(20) NULL', 'adult_price' => 'INT NOT NULL DEFAULT 15000', 'child_price' => 'INT NOT NULL DEFAULT 10000'], 'business_bookings' => ['reservation_type' => 'VARCHAR(20) NULL', 'adult_price' => 'INT NULL', 'child_price' => 'INT NULL', 'seating' => 'VARCHAR(20) NULL', 'special_requests' => 'VARCHAR(500) NULL', 'adult_count' => 'INT NULL', 'child_count' => 'INT NULL', 'total_millimes' => 'INT NULL'], 'review_targets' => ['created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'], 'reviews' => ['created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP', 'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', 'is_anonymous' => 'TINYINT(1) NOT NULL DEFAULT 0', 'moderated_by' => 'INT NULL DEFAULT NULL']] as $table => $columns) {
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
        self::upgradeFinanceTables($pdo);
        (new PromoService())->seedDefaults();
        self::seedAccounts($pdo);
        (new PackService())->seedDefaults();
        self::seedDemoBusinesses($pdo);
        self::seedDemoReviews($pdo);
        try { (new EventService())->seedDefaults(); } catch (Throwable $e) { error_log('[CityUp] Event demo data skipped: ' . $e->getMessage()); }

        $_SESSION['_schema_ok'] = self::SCHEMA_VERSION;
    }

    /** Demo directory so the home page is never empty on a fresh install (runs only while no business exists). */
    private static function seedDemoBusinesses(PDO $pdo): void
    {
        if ((int) $pdo->query('SELECT COUNT(*) FROM businesses')->fetchColumn() > 0) { return; }
        $cats = [
            'Restaurants' => 'Tunisian and international tables.',
            'Cafes' => 'Coffee, tea and pastries.',
            'Shopping' => 'Boutiques, crafts and concept stores.',
            'Culture' => 'Museums, bookshops and galleries.',
        ];
        $ic = $pdo->prepare('INSERT IGNORE INTO business_categories (name, description) VALUES (?, ?)');
        foreach ($cats as $n => $d) { $ic->execute([$n, $d]); }
        $ids = [];
        foreach ($pdo->query('SELECT id, name FROM business_categories')->fetchAll() as $r) { $ids[$r['name']] = (int) $r['id']; }
        $items = [
            ['Restaurants', 'Dar El Jeld', 'Rue Dar El Jeld, Medina of Tunis', 'Refined Tunisian cuisine served in a restored Medina palace.'],
            ['Restaurants', 'Le Golfe', 'Port de La Goulette, Tunis', 'Fresh seafood by the harbour, a local classic.'],
            ['Cafes', 'Cafe des Nattes', 'Sidi Bou Said, Tunis', 'The legendary terrace with mint tea and views over the bay.'],
            ['Cafes', 'Cafe de Tunis', 'Avenue Habib Bourguiba, Tunis', 'A quiet corner on the main avenue for coffee and pastries.'],
            ['Shopping', 'Souk El Attarine', 'Medina of Tunis', 'Perfumes, spices and handmade crafts in the historic souk.'],
            ['Shopping', 'Nabeul Pottery House', 'Avenue Farhat Hached, Nabeul', 'Hand-painted ceramics from local artisans.'],
            ['Culture', 'Bardo Museum Shop', 'Le Bardo, Tunis', 'Books, prints and gifts inspired by the mosaic collection.'],
            ['Culture', 'Librairie Al Kitab', 'Avenue Habib Bourguiba, Tunis', 'An independent bookshop with a French and Arabic selection.'],
        ];
        $ib = $pdo->prepare("INSERT IGNORE INTO businesses (category_id, name, address, description, status) VALUES (?, ?, ?, ?, 'approved')");
        $img = ['Restaurants' => 'restaurant.png', 'Cafes' => 'coffee.png', 'Shopping' => 'fashion.png', 'Culture' => 'books.png'];
        $ip = $pdo->prepare('INSERT IGNORE INTO business_photos (business_id, mime, photo) VALUES (?, ?, ?)');
        foreach ($items as [$c, $n, $a, $d]) {
            if (!isset($ids[$c])) { continue; }
            $ib->execute([$ids[$c], $n, $a, $d]);
            $bid = (int) $pdo->lastInsertId();
            $file = __DIR__ . '/../../public/assets/' . ($img[$c] ?? '');
            if ($bid && is_file($file)) { $ip->bindValue(1, $bid, PDO::PARAM_INT); $ip->bindValue(2, 'image/png'); $ip->bindValue(3, file_get_contents($file), PDO::PARAM_LOB); $ip->execute(); }
        }
    }

    /** A few approved reviews so rankings are not empty on a fresh install (runs only while there are no reviews). */
    private static function seedDemoReviews(PDO $pdo): void
    {
        if ((int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn() > 0) { return; }
        $users = $pdo->query("SELECT id FROM users ORDER BY id LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
        if (count($users) < 2) { return; }
        $targets = [
            ['Cafe des Nattes', 'business', [[5, 'The best view in Sidi Bou Said. Mint tea with pine nuts is a must.'], [4, 'Lovely terrace, a bit crowded on weekends but worth it.']]],
            ['Dar El Jeld', 'business', [[5, 'A beautiful palace and a flawless dinner. Book ahead.']]],
            ['Carthage Jazz Nights', 'event', [[5, 'Great line-up and a magical open-air setting.'], [4, 'Good sound, arrive early for a seat.']]],
            ['Avenue Habib Bourguiba', 'place', [[4, 'Perfect for an evening walk, lots of cafes.']]],
        ];
        $it = $pdo->prepare('INSERT INTO review_targets (name, type, created_by) VALUES (?, ?, ?)');
        $ir = $pdo->prepare("INSERT INTO reviews (target_id, user_id, rating, comment, status, moderated_by) VALUES (?, ?, ?, ?, 'approved', ?)");
        foreach ($targets as [$name, $type, $reviews]) {
            $find = $pdo->prepare('SELECT id FROM review_targets WHERE name = ? LIMIT 1');
            $find->execute([$name]);
            $tid = (int) $find->fetchColumn();
            if (!$tid) { $it->execute([$name, $type, (int) $users[0]]); $tid = (int) $pdo->lastInsertId(); }
            foreach ($reviews as $i => [$rating, $comment]) { $ir->execute([$tid, (int) $users[$i % count($users)], $rating, $comment, (int) $users[0]]); }
        }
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

    private static function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $q = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
        );
        $q->execute(['t' => $table, 'c' => $column]);
        return (int) $q->fetchColumn() > 0;
    }

    private static function upgradeFinanceTables(PDO $pdo): void
    {
        $columns = [
            ['subscription_packs', 'daily_limit', 'ALTER TABLE subscription_packs ADD COLUMN daily_limit DECIMAL(10,3) NOT NULL DEFAULT 1000.000 AFTER topup_limit'],
            ['payments', 'promo_code', "ALTER TABLE payments ADD COLUMN promo_code VARCHAR(30) NOT NULL DEFAULT '' AFTER failure_reason"],
            ['payments', 'idem_key', 'ALTER TABLE payments ADD COLUMN idem_key CHAR(32) NULL DEFAULT NULL AFTER promo_code'],
            ['payments', 'sub_mode', "ALTER TABLE payments ADD COLUMN sub_mode ENUM('new','renew','upgrade') NULL DEFAULT NULL AFTER idem_key"],
            ['payments', 'sub_months', 'ALTER TABLE payments ADD COLUMN sub_months TINYINT UNSIGNED NULL DEFAULT NULL AFTER sub_mode'],
        ];
        foreach ($columns as [$table, $column, $sql]) {
            if (!self::columnExists($pdo, $table, $column)) {
                $pdo->exec($sql);
            }
        }
        $q = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND INDEX_NAME = 'uq_pay_idem'"
        );
        if ((int) $q->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE payments ADD UNIQUE KEY uq_pay_idem (idem_key)');
        }
        $q = $pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'purpose'"
        );
        if (str_contains((string) $q->fetchColumn(), "'reservation'")) {
            $pdo->exec("ALTER TABLE payments MODIFY purpose ENUM('subscription','topup','taxi','private_car','hotel','reservation','experience') NOT NULL");
            $pdo->exec("UPDATE payments SET purpose = 'experience' WHERE purpose = 'reservation'");
            $pdo->exec("ALTER TABLE payments MODIFY purpose ENUM('subscription','topup','taxi','private_car','hotel','experience') NOT NULL");
        }
        $q = $pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wallet_transactions' AND COLUMN_NAME = 'reason'"
        );
        if (!str_contains((string) $q->fetchColumn(), "'points'")) {
            $pdo->exec("ALTER TABLE wallet_transactions MODIFY reason ENUM('topup','cashback','payment','refund','bonus','points') NOT NULL");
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
