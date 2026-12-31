<?php
declare(strict_types=1);

final class ReviewRules
{
    public const TRUSTED_SCORE = 5;
    public const BLOCKED_SCORE = -3;
    public const REJECT_PENALTY = 2;
    public const FLOOD_MAX = 3;
    public const FLOOD_HOURS = 24;
    public const CAPS_RATIO = 0.7;
    public const TREND_DAYS = 30;
    public const TREND_DELTA = 0.3;
    public const REPLY_MIN = 5;
    public const REPLY_MAX = 600;
    public const COMMENT_MIN = 10;
    public const COMMENT_MAX = 1200;
    public const MIN_LETTERS = 5;
    public const EMOJI_MAX = 10;
    public const EMOJI_PATTERN = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{2B55}]/u';
    public const EMOJIS = ['😀', '😍', '😂', '😊', '😢', '😡', '👍', '👎', '❤️', '🔥', '⭐', '🎉', '☕', '🍽️', '🛍️', '🏛️'];
    public const PHOTO_MAX_BYTES = 2097152;
    public const PHOTO_MIN_SIDE = 200;
    public const PHOTO_MAX_SIDE = 6000;
    public const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const PHOTO_DIR = 'public/uploads/reviews';
    public const BANNED_WORDS = ['arnaque', 'idiot', 'nul a chier', 'connard', 'merde', 'scam', 'stupid', 'casino', 'viagra', 'crypto'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public static function scoreFrom(int $approved, int $rejected): int
    {
        return $approved - self::REJECT_PENALTY * $rejected;
    }

    public static function levelOf(int $score): string
    {
        if ($score >= self::TRUSTED_SCORE) {
            return 'trusted';
        }
        if ($score <= self::BLOCKED_SCORE) {
            return 'blocked';
        }
        return 'normal';
    }

    public static function levelLabel(string $level): string
    {
        return ['trusted' => 'Contributeur fiable', 'blocked' => 'Publication suspendue', 'normal' => 'Contributeur'][$level] ?? $level;
    }

    public function reputation(int $userId): array
    {
        $q = $this->db->prepare(
            "SELECT COALESCE(SUM(status = 'approved'), 0) AS approved,
                    COALESCE(SUM(status = 'rejected'), 0) AS rejected,
                    COALESCE(SUM(status = 'pending'), 0) AS pending
             FROM reviews WHERE user_id = :u"
        );
        $q->execute(['u' => $userId]);
        $row = $q->fetch();
        $score = self::scoreFrom((int) $row['approved'], (int) $row['rejected']);
        return [
            'approved' => (int) $row['approved'],
            'rejected' => (int) $row['rejected'],
            'pending'  => (int) $row['pending'],
            'score'    => $score,
            'level'    => self::levelOf($score),
        ];
    }

    public function recentCount(int $userId): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = :u AND created_at >= DATE_SUB(NOW(), INTERVAL ' . self::FLOOD_HOURS . ' HOUR)');
        $q->execute(['u' => $userId]);
        return (int) $q->fetchColumn();
    }

    public static function spamReasons(string $comment): array
    {
        $reasons = [];
        if (preg_match('~(https?://|www\.|\.com\b|\.net\b|\.tn\b)~i', $comment)) {
            $reasons[] = 'Lien externe';
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $comment) ?? '';
        $total = mb_strlen($letters);
        if ($total >= 10) {
            $upper = mb_strlen(preg_replace('/[^\p{Lu}]/u', '', $letters) ?? '');
            if ($upper / $total > self::CAPS_RATIO) {
                $reasons[] = 'Trop de majuscules';
            }
        }
        if (preg_match('/(.)\1{4,}/u', $comment)) {
            $reasons[] = 'Caractères répétés';
        }
        $lower = mb_strtolower($comment);
        foreach (self::BANNED_WORDS as $word) {
            if (str_contains($lower, $word)) {
                $reasons[] = 'Mot interdit';
                break;
            }
        }
        return $reasons;
    }

    public static function emojiCount(string $text): int
    {
        return (int) preg_match_all(self::EMOJI_PATTERN, $text);
    }

    public static function letterCount(string $text): int
    {
        return (int) preg_match_all('/\p{L}/u', $text);
    }

    public static function checkRating(mixed $rating): ?string
    {
        $i = filter_var($rating, FILTER_VALIDATE_INT);
        return ($i !== false && $i >= 1 && $i <= 5) ? null : 'Choisissez une note entre 1 et 5 étoiles.';
    }

    public static function checkComment(string $comment): array
    {
        $errors = [];
        $len = mb_strlen($comment);
        if ($len === 0) {
            return ['Le commentaire est obligatoire.'];
        }
        if ($len < self::COMMENT_MIN) {
            $errors[] = 'Le commentaire doit contenir au moins ' . self::COMMENT_MIN . ' caractères.';
        }
        if ($len > self::COMMENT_MAX) {
            $errors[] = 'Le commentaire ne doit pas dépasser ' . self::COMMENT_MAX . ' caractères.';
        }
        if (self::letterCount($comment) < self::MIN_LETTERS) {
            $errors[] = 'Le commentaire doit contenir au moins ' . self::MIN_LETTERS . ' lettres : un avis ne peut pas être composé uniquement d\'emojis ou de symboles.';
        }
        if (self::emojiCount($comment) > self::EMOJI_MAX) {
            $errors[] = 'Maximum ' . self::EMOJI_MAX . ' emojis par avis.';
        }
        return $errors;
    }

    public static function checkText(string $value, string $label, int $min, int $max): ?string
    {
        $len = mb_strlen($value);
        if ($len === 0) {
            return $label . ' est obligatoire.';
        }
        if ($len < $min) {
            return $label . ' doit contenir au moins ' . $min . ' caractères.';
        }
        if ($len > $max) {
            return $label . ' ne doit pas dépasser ' . $max . ' caractères.';
        }
        return null;
    }

    public static function hasUpload(?array $file): bool
    {
        return is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public static function checkPhoto(array $file): ?string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return 'La photo ne doit pas dépasser 2 Mo.';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return 'Le téléversement de la photo a échoué. Réessayez.';
        }
        if ((int) $file['size'] > self::PHOTO_MAX_BYTES) {
            return 'La photo ne doit pas dépasser 2 Mo.';
        }
        $info = @getimagesize((string) $file['tmp_name']);
        if ($info === false || !isset(self::PHOTO_TYPES[$info['mime'] ?? ''])) {
            return 'Format de photo non accepté : utilisez JPG, PNG ou WEBP.';
        }
        [$width, $height] = $info;
        if (min($width, $height) < self::PHOTO_MIN_SIDE) {
            return 'La photo est trop petite (minimum ' . self::PHOTO_MIN_SIDE . ' × ' . self::PHOTO_MIN_SIDE . ' pixels).';
        }
        if (max($width, $height) > self::PHOTO_MAX_SIDE) {
            return 'La photo est trop grande (maximum ' . self::PHOTO_MAX_SIDE . ' pixels de côté).';
        }
        return null;
    }

    public static function photoDir(): string
    {
        return dirname(__DIR__, 2) . '/' . self::PHOTO_DIR;
    }

    public static function storePhoto(array $file): string
    {
        $info = getimagesize((string) $file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::PHOTO_TYPES[$info['mime']];
        $dir = self::photoDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Impossible d\'enregistrer la photo.');
        }
        return $name;
    }

    public static function deletePhotoFile(?string $name): void
    {
        if ($name === null || $name === '' || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $name)) {
            return;
        }
        $path = self::photoDir() . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function trendOf(float $average, float $recentAverage, int $recentCount): string
    {
        if ($recentCount === 0 || $average <= 0) {
            return 'none';
        }
        $delta = $recentAverage - $average;
        if ($delta >= self::TREND_DELTA) {
            return 'up';
        }
        if ($delta <= -self::TREND_DELTA) {
            return 'down';
        }
        return 'stable';
    }

    public function distribution(int $targetId = 0): array
    {
        $sql = "SELECT rating, COUNT(*) AS n FROM reviews WHERE status = 'approved'" . ($targetId ? ' AND target_id = :t' : '') . ' GROUP BY rating';
        $q = $this->db->prepare($sql);
        $q->execute($targetId ? ['t' => $targetId] : []);
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($q->fetchAll() as $row) {
            $dist[(int) $row['rating']] = (int) $row['n'];
        }
        return $dist;
    }

    public function topContributors(int $limit = 5): array
    {
        $rows = $this->db->query(
            "SELECT u.id, u.username,
                    COALESCE(SUM(r.status = 'approved'), 0) AS approved,
                    COALESCE(SUM(r.status = 'rejected'), 0) AS rejected
             FROM users u JOIN reviews r ON r.user_id = u.id
             GROUP BY u.id, u.username"
        )->fetchAll();
        foreach ($rows as &$row) {
            $row['score'] = self::scoreFrom((int) $row['approved'], (int) $row['rejected']);
            $row['level'] = self::levelOf($row['score']);
        }
        unset($row);
        usort($rows, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($rows, 0, $limit);
    }
}
