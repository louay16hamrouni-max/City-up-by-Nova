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
