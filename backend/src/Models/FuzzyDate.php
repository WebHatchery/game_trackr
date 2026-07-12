<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

final class FuzzyDate
{
    public const PRECISIONS = ['day', 'month', 'quarter', 'year', 'tba'];

    /**
     * Human display for a release date at its known precision:
     * day → "12 May 2026", month → "May 2026", quarter → "Q2 2026",
     * year → "2026", tba/unknown → "TBA".
     */
    public static function display(?string $date, string $precision): string
    {
        if ($date === null || $date === '' || $precision === 'tba') {
            return 'TBA';
        }

        $dt = new DateTimeImmutable($date);

        return match ($precision) {
            'day' => $dt->format('j M Y'),
            'month' => $dt->format('M Y'),
            'quarter' => 'Q' . (string) (int) ceil(((int) $dt->format('n')) / 3) . ' ' . $dt->format('Y'),
            'year' => $dt->format('Y'),
            default => 'TBA',
        };
    }

    /**
     * Only day-precision dates may appear in day-bounded dashboard windows;
     * a "2026" placeholder date must never show up in "coming this week".
     */
    public static function isExact(string $precision): bool
    {
        return $precision === 'day';
    }
}
