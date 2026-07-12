<?php

declare(strict_types=1);

namespace Tests;

use App\Services\ReleaseWindows;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ReleaseWindowsTest extends TestCase
{
    private ReleaseWindows $windows;

    protected function setUp(): void
    {
        $this->windows = new ReleaseWindows(new DateTimeImmutable('2026-07-12'));
    }

    public function testComingWeekIsTodayThroughSevenDays(): void
    {
        $this->assertSame(['2026-07-12', '2026-07-19'], $this->windows->comingWeek());
    }

    public function testComingMonthStartsAfterWeekWindowEnds(): void
    {
        [$from, $to] = $this->windows->comingMonth();
        $this->assertSame('2026-07-20', $from, 'month window must not overlap the week window');
        $this->assertSame('2026-08-11', $to);
    }

    public function testJustReleasedLooksBackFourteenDays(): void
    {
        $this->assertSame(['2026-06-28', '2026-07-12'], $this->windows->justReleased());
    }

    public function testDateChangedWindowLooksBackThirtyDays(): void
    {
        $this->assertSame('2026-06-12 00:00:00', $this->windows->dateChangedSince());
    }
}
