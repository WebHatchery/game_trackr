<?php

declare(strict_types=1);

namespace Tests;

use App\Models\FuzzyDate;
use PHPUnit\Framework\TestCase;

final class FuzzyDateTest extends TestCase
{
    public function testDayPrecisionShowsFullDate(): void
    {
        $this->assertSame('12 May 2026', FuzzyDate::display('2026-05-12', 'day'));
    }

    public function testMonthPrecisionShowsMonthAndYear(): void
    {
        $this->assertSame('May 2026', FuzzyDate::display('2026-05-01', 'month'));
    }

    public function testQuarterPrecisionComputesQuarter(): void
    {
        $this->assertSame('Q1 2026', FuzzyDate::display('2026-01-01', 'quarter'));
        $this->assertSame('Q2 2026', FuzzyDate::display('2026-05-12', 'quarter'));
        $this->assertSame('Q3 2026', FuzzyDate::display('2026-07-01', 'quarter'));
        $this->assertSame('Q4 2026', FuzzyDate::display('2026-12-31', 'quarter'));
    }

    public function testYearPrecisionShowsYearOnly(): void
    {
        $this->assertSame('2027', FuzzyDate::display('2027-01-01', 'year'));
    }

    public function testTbaAndNullShowTba(): void
    {
        $this->assertSame('TBA', FuzzyDate::display(null, 'day'));
        $this->assertSame('TBA', FuzzyDate::display('2026-05-12', 'tba'));
        $this->assertSame('TBA', FuzzyDate::display('', 'day'));
    }

    public function testOnlyDayPrecisionIsExact(): void
    {
        $this->assertTrue(FuzzyDate::isExact('day'));

        foreach (['month', 'quarter', 'year', 'tba'] as $fuzzy) {
            $this->assertFalse(FuzzyDate::isExact($fuzzy), "{$fuzzy} must be excluded from day-bounded windows");
        }
    }
}
