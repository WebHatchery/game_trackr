<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/**
 * Date ranges for the four dashboard sections, relative to a fixed "today"
 * so the boundaries are unit-testable.
 */
final class ReleaseWindows
{
    public function __construct(private readonly DateTimeImmutable $today)
    {
    }

    /** @return array{string, string} [from, to] inclusive Y-m-d */
    public function comingWeek(): array
    {
        return [$this->today->format('Y-m-d'), $this->today->modify('+7 days')->format('Y-m-d')];
    }

    /** @return array{string, string} */
    public function comingMonth(): array
    {
        return [$this->today->modify('+8 days')->format('Y-m-d'), $this->today->modify('+30 days')->format('Y-m-d')];
    }

    /** @return array{string, string} */
    public function justReleased(): array
    {
        return [$this->today->modify('-14 days')->format('Y-m-d'), $this->today->format('Y-m-d')];
    }

    /** Y-m-d H:i:s lower bound for "recently changed" release dates. */
    public function dateChangedSince(): string
    {
        return $this->today->modify('-30 days')->format('Y-m-d') . ' 00:00:00';
    }
}
