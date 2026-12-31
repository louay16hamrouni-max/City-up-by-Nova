<?php
declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    static $cfg = null;
    $cfg ??= require __DIR__ . '/../config/config.php';
    $value = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function h(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function starsHtml(float $value): string
{
    $value = max(0.0, min(5.0, $value));
    $label = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') ?: '0';
    return '<span class="stars" style="--v:' . number_format($value, 2, '.', '') . '" role="img" aria-label="' . $label . ' sur 5">★★★★★</span>';
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function verifyCsrf(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf(), $sent)) {
        abort(403, 'Invalid or expired security token. Please go back, reload the page and try again.');
    }
}

function bookingApiRequest(): bool
{
    return ($_GET['page'] ?? '') === 'business-availability';
}

function bookingApiError(int $code, string $message): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function redirectTo(string $page, array $params = []): never
{
    if (bookingApiRequest()) {
        bookingApiError(401, 'Your session is no longer valid. Please sign in again.');
    }
    header('Location: index.php?' . http_build_query(array_merge(['page' => $page], $params)));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function takeFlashes(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

function abort(int $code, string $message = ''): never
{
    if (bookingApiRequest()) bookingApiError($code, $message ?: 'Availability unavailable.');
    $titles = [
        400 => 'Bad request', 403 => 'Access denied', 404 => 'Page not found',
        405 => 'Method not allowed', 503 => 'Service unavailable',
    ];
    http_response_code($code);
    $title = $titles[$code] ?? 'Error';
    $message = $message !== '' ? $message : $title;
    $back = AuthController::isAuthenticated() ? 'index.php?page=account' : 'index.php?page=home';
    require __DIR__ . '/Views/error.php';
    exit;
}

function clientIp(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function positiveInt(mixed $v): int
{
    $i = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $i === false ? 0 : (int) $i;
}

const ROLES = ['user', 'moderator', 'admin'];

function currentRole(): string
{
    return AuthController::isAuthenticated() ? (string) ($_SESSION['role'] ?? 'user') : 'guest';
}

function hasRole(string ...$roles): bool
{
    return in_array(currentRole(), $roles, true);
}

function canAccessBackOffice(): bool
{
    return hasRole('admin', 'moderator');
}

function paginate(int $total, int $page, ?int $perPage = null): array
{
    $perPage = $perPage ?? (int) config('per_page', 10);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'perPage' => $perPage, 'total' => $total, 'offset' => ($page - 1) * $perPage];
}

function pageUrl(array $override): string
{
    $params = array_merge($_GET, $override);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        }
    }
    return 'index.php?' . http_build_query($params);
}

function money(float $amount, bool $withCurrency = true): string
{
    $text = number_format($amount, 3, '.', ' ');
    return $withCurrency ? $text . ' ' . (string) config('finance.currency', 'TND') : $text;
}

function packBadge(): ?array
{
    static $badge = false;
    if ($badge !== false) {
        return $badge;
    }
    $badge = null;
    if (AuthController::isAuthenticated()) {
        try {
            $pack = (new SubscriptionService())->activePack((int) $_SESSION['user_id']);
            $badge = ['name' => $pack->getName(), 'icon' => $pack->getIcon(), 'accent' => $pack->getAccent(), 'free' => $pack->isFree()];
        } catch (PDOException $e) {
            $badge = null;
        }
    }
    return $badge;
}


function idemField(): string
{
    return '<input type="hidden" name="idem" value="' . bin2hex(random_bytes(16)) . '">';
}

/** Format a SQL datetime value for an HTML datetime-local input. */
function evInputDt(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d\\TH:i');
    } catch (Throwable) {
        return '';
    }
}

/** Format an event/activity date range for display. */
function evWhen(?string $start, ?string $end = null): string
{
    if (!$start) {
        return 'Date to be announced';
    }
    try {
        $from = new DateTimeImmutable($start);
        $startText = $from->format('d M Y, H:i');
        if (!$end) {
            return $startText;
        }
        $to = new DateTimeImmutable($end);
        if ($from->format('Y-m-d') === $to->format('Y-m-d')) {
            return $from->format('d M Y') . ' · ' . $from->format('H:i') . '–' . $to->format('H:i');
        }
        return $startText . ' – ' . $to->format('d M Y, H:i');
    } catch (Throwable) {
        return (string) $start;
    }
}

/** Format an event/activity price using the application's configured currency. */
function evPrice(float|int|string|null $amount): string
{
    return money((float) ($amount ?? 0));
}

/** Build a safe event cover style. The image is the top layer; the gradient is fallback only. */
function evCoverStyle(EventModel $event): string
{
    $gradient = $event->getGradient();
    $cover = $event->getCoverImage();
    if ($cover === null || trim($cover) === '') {
        return 'background: ' . $gradient . ';';
    }

    // Keep only the stored basename to prevent path traversal and encode URL characters.
    $file = rawurlencode(basename($cover));
    $url = 'public/uploads/events/' . $file;

    // CSS background layers are painted front-to-back. Put the image first so an
    // opaque category gradient cannot hide the uploaded cover image.
    return 'background-image: url("' . $url . '"); background-color: #173b68; background-size: cover; background-position: center; background-repeat: no-repeat;';
}
