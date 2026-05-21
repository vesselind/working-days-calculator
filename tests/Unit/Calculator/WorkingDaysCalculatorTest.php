<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Unit\Calculator;

use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Calculator\WorkingDaysCalculator;
use Vesselind\WorkingDaysCalculator\Model\HolidayType;
use Vesselind\WorkingDaysCalculator\Model\WorkPeriod;

class WorkingDaysCalculatorTest extends TestCase
{
    private WorkingDaysCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new WorkingDaysCalculator();
    }

    // --- US1 Tests ---

    public function testWorkingDaysInMonth2025January(): void
    {
        $result = $this->calculator->workingDaysInMonth(2025, 1);
        // Jan 1, 2025 = Wednesday; 8 weekends; 1 non-wknd holiday (Jan 1)
        $this->assertSame(22, $result->workingDays);
    }

    public function testWorkingDaysInMonth2026May(): void
    {
        $result = $this->calculator->workingDaysInMonth(2026, 5);
        $this->assertSame(18, $result->workingDays);
    }

    public function testInvariantTotalCalendarDays(): void
    {
        $result = $this->calculator->workingDaysInMonth(2025, 1);
        $this->assertSame(31, $result->totalCalendarDays);
        $this->assertSame(
            $result->totalCalendarDays,
            $result->workingDays + $result->weekendDays + $result->publicHolidayDays,
            'totalCalendarDays must equal workingDays + weekendDays + publicHolidayDays'
        );
    }

    public function testWorkingDaysInYear2025(): void
    {
        $result = $this->calculator->workingDaysInYear(2025);
        // Sum: 22+20+20+20+19+21+23+21+20+23+19+20 = 248
        $expectedTotal = 22 + 20 + 20 + 20 + 19 + 21 + 23 + 21 + 20 + 23 + 19 + 20;
        $this->assertSame($expectedTotal, $result->workingDays);
    }

    public function testWorkingDaysInPeriodCustomRange(): void
    {
        $period = new WorkPeriod(
            new \Carbon\CarbonImmutable('2025-01-01'),
            new \Carbon\CarbonImmutable('2025-01-31')
        );
        $result = $this->calculator->workingDaysInPeriod($period);
        // Jan 2025: 22 working days (Jan 1=Wed is a holiday; 8 weekends)
        $this->assertSame(22, $result->workingDays);
    }

    public function testHolidaysInPeriodReturnsHolidayObjects(): void
    {
        $period   = WorkPeriod::forMonth(2025, 1);
        $holidays = $this->calculator->holidaysInPeriod($period);

        $this->assertIsArray($holidays);
        $this->assertNotEmpty($holidays);
        foreach ($holidays as $holiday) {
            $this->assertInstanceOf(\Vesselind\WorkingDaysCalculator\Model\Holiday::class, $holiday);
        }
    }

    public function testThrowsForYear1999(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(1999, 1);
    }

    public function testThrowsForYear2101(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(2101, 1);
    }

    public function testThrowsForMonth0(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(2025, 0);
    }

    public function testThrowsForMonth13(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(2025, 13);
    }

    // --- US2 Tests ---

    public function testWorkingHoursInMonth2025January(): void
    {
        $result = $this->calculator->workingHoursInMonth(2025, 1);
        // 22 days × 8 hours = 176
        $this->assertSame(22 * 8, $result->totalWorkingHours);
    }

    public function testWorkingHoursInYear2025(): void
    {
        $yearResult  = $this->calculator->workingDaysInYear(2025);
        $hoursResult = $this->calculator->workingHoursInYear(2025);
        $this->assertSame($yearResult->workingDays * 8, $hoursResult->totalWorkingHours);
    }

    public function testWorkingHoursInPeriodWithCustomHoursPerDay(): void
    {
        $period = WorkPeriod::forMonth(2025, 1); // 22 working days
        $result = $this->calculator->workingHoursInPeriod($period, 6);
        $this->assertSame(22 * 6, $result->totalWorkingHours);
        $this->assertSame(6, $result->hoursPerDay);
    }

    public function testWorkingHoursCustomHoursPerDayReflectedInResult(): void
    {
        $result = $this->calculator->workingHoursInMonth(2025, 1, 7);
        $this->assertSame(7, $result->hoursPerDay);
        $this->assertSame($result->workingDays * 7, $result->totalWorkingHours);
    }

    public function testWorkingHoursThrowsForHoursPerDayLessThan1(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingHoursInMonth(2025, 1, 0);
    }
}

