<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if ($isHttps) {
    ini_set('session.cookie_secure', '1');
}
$sessionConfig = require __DIR__ . '/config/config.php';
ini_set('session.gc_maxlifetime', (string) max($sessionConfig['session_lifetime'], $sessionConfig['admin_session_lifetime']));
session_start();

$sessionLifetime = (($_SESSION['role'] ?? '') === 'admin')
    ? $sessionConfig['admin_session_lifetime']
    : $sessionConfig['session_lifetime'];
$sessionExpired = false;
if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) >= $sessionLifetime) {
    $sessionExpired = true;
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header(
    "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
    . (in_array($_GET['page'] ?? '', ['business-detail','cityhub'], true) ? "frame-src https://www.openstreetmap.org; " : "")
    . "img-src 'self' data:; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'"
);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

spl_autoload_register(static function (string $class): void {
    foreach (['app/Core', 'app/Models', 'app/Controllers', 'app/Services'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/config/database.php';

if ($sessionExpired) {
    flash('error', sprintf('Your session expired after %d minutes of inactivity. Please sign in again.', intdiv($sessionLifetime, 60)));
}

try {
    Installer::ensure();
} catch (PDOException $e) {
    unset($_SESSION['_schema_ok']);
    if (bookingApiRequest()) {
        error_log('[CityUp] Availability setup: ' . $e->getMessage());
        bookingApiError(503, 'Database unavailable. Check MySQL and try again.');
    }
    $serverDown = Installer::isServerDown($e);
    http_response_code(503);
    require __DIR__ . '/app/Views/db_error.php';
    exit;
}

$router = new Router();
$page = query('page', 'home');
try {
    if ($page !== 'business-availability' && AuthController::isAuthenticated()) {
        (new SubscriptionService())->refresh((int) $_SESSION['user_id']);
    }
    $router->dispatch($page);
} catch (PDOException $e) {
    error_log('[CityUp] Database error on page "' . $page . '": ' . $e->getMessage());
    abort(503, 'A database error occurred. Check that MySQL is running, then try again.');
}

