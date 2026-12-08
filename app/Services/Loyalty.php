<?php
declare(strict_types=1);

final class Loyalty
{
    public const LEVELS = [
        ['name' => 'Bronze',   'from' => 0,    'bonus' => 0.0, 'color' => '#b9763f', 'icon' => 'fa-medal'],
        ['name' => 'Silver',   'from' => 500,  'bonus' => 0.5, 'color' => '#8795ab', 'icon' => 'fa-medal'],
        ['name' => 'Gold',     'from' => 2000, 'bonus' => 1.0, 'color' => '#e3a400', 'icon' => 'fa-trophy'],
        ['name' => 'Platinum', 'from' => 5000, 'bonus' => 1.5, 'color' => '#2fa4b8', 'icon' => 'fa-gem'],
    ];

    public static function forPoints(int $points): array
    {
        $index = 0;
        foreach (self::LEVELS as $i => $level) {
            if ($points >= $level['from']) {
                $index = $i;
            }
        }
        $current = self::LEVELS[$index];
        $next = self::LEVELS[$index + 1] ?? null;
        $progress = 100;
        if ($next !== null) {
            $span = max(1, $next['from'] - $current['from']);
            $progress = (int) min(100, round((($points - $current['from']) / $span) * 100));
        }
        return $current + ['next' => $next, 'progress' => $progress, 'missing' => $next ? max(0, $next['from'] - $points) : 0];
    }
}
