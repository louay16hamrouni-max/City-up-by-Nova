<?php
declare(strict_types=1);

class AuthController extends Controller
{
    private const DUMMY_HASH = '$2y$10$HVI9LPNQeyxplGpAuwhFtOjngYkQcqsHcClUX6AhwmOIBu.oU8y3C';

    private PDO $db;
    private static ?array $current = null;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public static function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
    }

    public static function currentUser(): ?array
    {
        if (!self::isAuthenticated()) {
            return null;
        }
        if (self::$current !== null) {
            return self::$current;
        }

        $q = Database::getConnexion()->prepare(
            'SELECT id, username, email, role, status FROM users WHERE id = :id LIMIT 1'
        );
        $q->execute(['id' => (int) $_SESSION['user_id']]);
        $row = $q->fetch();

        if (!$row || $row['status'] === 'blocked') {
            $blocked = (bool) $row;
            self::destroySession();
            session_start();
            session_regenerate_id(true);
            flash('error', $blocked
                ? 'Your account has been suspended. Please contact an administrator.'
                : 'Your account no longer exists.');
            redirectTo('login');
        }

        $_SESSION['role'] = (string) $row['role'];
        $_SESSION['username'] = (string) $row['username'];
        return self::$current = $row;
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            $page = query('page');
            if ($page !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['intended'] = $page;
            }
            flash('error', 'Please sign in to access this page.');
            redirectTo('login');
        }
        self::currentUser();
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();
        $user = self::currentUser();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            abort(403, 'You do not have the required permissions to open this page.');
        }
    }

    private static function homeFor(string $role): string
    {
        return in_array($role, ['admin', 'moderator'], true) ? 'dashboard' : 'account';
    }

    public function register(): void
    {
        if (self::isAuthenticated()) {
            redirectTo('account');
        }
        $errors = [];
        $old = ['username' => '', 'email' => ''];

        if (isPost()) {
            verifyCsrf();
            $old = ['username' => post('username'), 'email' => post('email')];
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirm'] ?? '');

            $errors = Validator::collect(
                Validator::username($old['username']),
                Validator::email($old['email']),
                Validator::password($password),
                Validator::passwordConfirm($password, $confirm)
            );

            if (!$errors) {
                $q = $this->db->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
                $q->execute(['email' => $old['email'], 'username' => $old['username']]);
                if ($q->fetch()) {
                    $errors[] = 'This email or username is already taken.';
                } else {
                    $q = $this->db->prepare(
                        "INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, 'user')"
                    );
                    try {
                        $q->execute([
                            'username' => $old['username'],
                            'email'    => $old['email'],
                            'password' => password_hash($password, PASSWORD_DEFAULT),
                        ]);
                        flash('success', 'Account created successfully. You can now sign in.');
                        redirectTo('login');
                    } catch (PDOException $e) {
                        $errors[] = 'Unable to create the account. Please check your details.';
                    }
                }
            }
        }
        $this->render('register', compact('errors', 'old') + ['title' => 'CityUp | Register']);
    }

    public function login(): void
    {
        if (self::isAuthenticated()) {
            redirectTo(self::homeFor((string) ($_SESSION['role'] ?? 'user')));
        }
        $errors = [];
        $old = ['email' => ''];

        if (isPost()) {
            verifyCsrf();
            $old['email'] = post('email');
            $password = (string) ($_POST['password'] ?? '');

            if ($old['email'] === '' || $password === '') {
                $errors[] = 'Please enter your email and password.';
            } elseif (($wait = $this->lockedMinutes($old['email'])) > 0) {
                $errors[] = "Too many failed attempts. Please try again in $wait minute(s).";
            } else {
                $q = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
                $q->execute(['email' => $old['email']]);
                $row = $q->fetch();

                $passwordOk = password_verify($password, $row ? (string) $row['password'] : self::DUMMY_HASH);

                if (!$row || !$passwordOk) {
                    $this->recordFailedAttempt($old['email']);
                    $errors[] = 'Incorrect email or password.';
                } elseif ($row['status'] === 'blocked') {
                    $errors[] = 'This account has been suspended. Please contact an administrator.';
                } else {
                    $this->signIn($row);
                }
            }
        }
        $this->render('login', compact('errors', 'old') + ['title' => 'CityUp | Login', 'demoAccounts' => $this->demoAccounts()]);
    }

    private function demoAccounts(): array
    {
        if (!in_array(clientIp(), ['127.0.0.1', '::1'], true)) {
            return [];
        }
        $found = [];
        $q = $this->db->prepare('SELECT password, status FROM users WHERE email = :email');
        foreach ((array) config('seed_accounts', []) as $account) {
            $q->execute(['email' => $account['email']]);
            $row = $q->fetch();
            if ($row && $row['status'] === 'active' && password_verify($account['password'], (string) $row['password'])) {
                $found[] = ['role' => $account['role'], 'email' => $account['email'], 'password' => $account['password']];
            }
        }
        return $found;
    }

    private function signIn(array $row): never
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['username'] = (string) $row['username'];
        $_SESSION['role'] = (string) $row['role'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf']);

        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => (int) $row['id']]);
        $this->db->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => (string) $row['email']]);

        $role = (string) $row['role'];
        $intended = (string) ($_SESSION['intended'] ?? '');
        unset($_SESSION['intended']);
        $router = new Router();
        if ($intended !== '' && $router->isReturnable($intended) && $this->mayOpen($intended, $role)) {
            redirectTo($intended);
        }
        redirectTo(self::homeFor($role));
    }

    private function mayOpen(string $page, string $role): bool
    {
        $routes = require __DIR__ . '/../routes.php';
        $access = $routes[$page][2] ?? null;
        return $access === 'public' || $access === 'auth' || (is_array($access) && in_array($role, $access, true));
    }

    public function logout(): void
    {
        verifyCsrf();
        self::destroySession();
        session_start();
        flash('success', 'You have been signed out.');
        redirectTo('login');
    }

    private static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$current = null;
    }

    public static function terminateSession(): void
    {
        self::destroySession();
        session_start();
    }

    private function lockedMinutes(string $email): int
    {
        $max = (int) config('login_max_attempts', 5);
        $window = (int) config('login_lockout_minutes', 15);

        $q = $this->db->prepare(
            'SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, MIN(attempted_at), NOW()) AS age
             FROM login_attempts
             WHERE email = :email AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . $window . ' MINUTE)'
        );
        $q->execute(['email' => $email]);
        $byEmail = $q->fetch();

        $q = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip = :ip AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . $window . ' MINUTE)'
        );
        $q->execute(['ip' => clientIp()]);
        $byIp = (int) $q->fetchColumn();

        if ((int) $byEmail['n'] >= $max) {
            return max(1, (int) ceil(($window * 60 - (int) $byEmail['age']) / 60));
        }
        return $byIp >= $max * 4 ? $window : 0;
    }

    private function recordFailedAttempt(string $email): void
    {
        $this->db->prepare('INSERT INTO login_attempts (email, ip) VALUES (:email, :ip)')
            ->execute(['email' => mb_substr($email, 0, 150), 'ip' => clientIp()]);
        $this->db->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }

    public function account(): void
    {
        $q = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $q->execute(['id' => (int) $_SESSION['user_id']]);
        $user = UserModel::fromArray($q->fetch());

        $q = $this->db->prepare(
            'SELECT (SELECT COUNT(*) FROM favorites WHERE user_id = :a) AS favorites,
                    (SELECT COUNT(*) FROM reviews   WHERE user_id = :b) AS reviews'
        );
        $q->execute(['a' => $user->getId(), 'b' => $user->getId()]);
        $counts = $q->fetch();

        $this->render('account', compact('user', 'counts') + ['title' => 'CityUp | My Account', 'currentPage' => 'account']);
    }
}
