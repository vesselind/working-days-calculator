<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Calculator\WorkingDaysCalculator;
use Vesselind\WorkingDaysCalculator\Exception\InvalidDateRangeException;
use Vesselind\WorkingDaysCalculator\Model\WorkPeriod;

/**
 * T035: Edge-case and validation tests.
 */
class EdgeCaseTest extends TestCase
{
    private WorkingDaysCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new WorkingDaysCalculator();
    }

    public function testWorkPeriodEndBeforeStartThrowsInvalidDateRangeException(): void
    {
        $this->expectException(InvalidDateRangeException::class);
        $this->expectExceptionMessageMatches('/End date .+ must be on or after start date .+/');

        new WorkPeriod(
            new CarbonImmutable('2025-05-31'),
            new CarbonImmutable('2025-05-01')
        );
    }

    public function testWorkPeriodExceptionMessageFormat(): void
    {
        try {
            new WorkPeriod(
                new CarbonImmutable('2025-05-31'),
                new CarbonImmutable('2025-05-01')
            );
            $this->fail('Expected InvalidDateRangeException');
        } catch (InvalidDateRangeException $e) {
            $this->assertSame(
                'End date 2025-05-01 must be on or after start date 2025-05-31',
                $e->getMessage()
            );
        }
    }

    public function testWorkingDaysInMonthThrowsForYear1999(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(1999, 1);
    }

    public function testWorkingDaysInMonthThrowsForYear2101(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(2101, 1);
    }

    public function testWorkingDaysInMonthThrowsForMonth13(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(2025, 13);
    }

    public function testWorkingDaysInMonthThrowsForMonth0(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingDaysInMonth(2025, 0);
    }

    public function testWorkingHoursInMonthThrowsForHoursPerDayZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->workingHoursInMonth(2025, 1, 0);
    }

    public function testWorkingDaysInPeriodWithOnlyWeekendsReturnsZero(): void
    {
        // Jan 4-5, 2025 = Saturday-Sunday
        $period = new WorkPeriod(
            new CarbonImmutable('2025-01-04'),
            new CarbonImmutable('2025-01-05')
        );
        $result = $this->calculator->workingDaysInPeriod($period);
        $this->assertSame(0, $result->workingDays);
        $this->assertSame(2, $result->weekendDays);
        $this->assertSame(0, $result->publicHolidayDays);
    }

    public function testWorkingDaysInPeriodForSingleHolidayDate(): void
    {
        // Jan 1, 2025 is a holiday (New Year's Day)
        $period = new WorkPeriod(
            new CarbonImmutable('2025-01-01'),
            new CarbonImmutable('2025-01-01')
        );
        $result = $this->calculator->workingDaysInPeriod($period);
        $this->assertSame(0, $result->workingDays);
        $this->assertSame(1, $result->publicHolidayDays);
        $this->assertSame(0, $result->weekendDays);
    }

    public function testInvariantHoldsForMultipleMonths(): void
    {
        for ($m = 1; $m <= 12; $m++) {
            $result = $this->calculator->workingDaysInMonth(2025, $m);
            $this->assertSame(
                $result->totalCalendarDays,
                $result->workingDays + $result->weekendDays + $result->publicHolidayDays,
                "Invariant failed for 2025 month {$m}"
            );
        }
    }
}

