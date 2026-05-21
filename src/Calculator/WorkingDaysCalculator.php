<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Calculator;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Vesselind\WorkingDaysCalculator\Model\Holiday;
use Vesselind\WorkingDaysCalculator\Model\WorkPeriod;
use Vesselind\WorkingDaysCalculator\Model\WorkingDaysResult;
use Vesselind\WorkingDaysCalculator\Model\WorkingHoursResult;
use Vesselind\WorkingDaysCalculator\Resolver\CompensationDayResolver;
use Vesselind\WorkingDaysCalculator\Resolver\HolidayResolver;

/**
 * Main entry point for all Bulgarian working-day and working-hours calculations.
 *
 * Implements Bulgarian Labor Code art. 154 holiday rules, Orthodox Easter (Meeus/Julian),
 * compensation day shifts (art. 154 §2), and government-announced days off (art. 154 §3).
 */
final class WorkingDaysCalculator
{
    private readonly HolidayResolver $holidayResolver;

    /**
     * @param CarbonImmutable[] $governmentDaysOff
     *   Optional list of government-announced ad-hoc non-working days (art. 154 §3).
     *   Duplicate dates (already a weekend or existing holiday) are silently deduplicated.
     */
    public function __construct(
        private readonly array $governmentDaysOff = [],
    ) {
        $this->holidayResolver = new HolidayResolver(
            new EasterCalculator(),
            new CompensationDayResolver()
        );
    }

    /**
     * Returns working-day statistics for a calendar month.
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     * @throws \InvalidArgumentException if $month < 1 || $month > 12
     */
    public function workingDaysInMonth(int $year, int $month): WorkingDaysResult
    {
        $this->validateYear($year);
        $this->validateMonth($month);

        return $this->workingDaysInPeriod(WorkPeriod::forMonth($year, $month));
    }

    /**
     * Returns working-day statistics for a full calendar year.
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     */
    public function workingDaysInYear(int $year): WorkingDaysResult
    {
        $this->validateYear($year);

        return $this->workingDaysInPeriod(WorkPeriod::forYear($year));
    }

    /**
     * Returns working-day statistics for an arbitrary date range (both ends inclusive).
     *
     * @throws \WorkingDays\Exception\InvalidDateRangeException if period end < start
     */
    public function workingDaysInPeriod(WorkPeriod $period): WorkingDaysResult
    {
        $holidays   = $this->holidayResolver->resolve($period, $this->governmentDaysOff);
        $holidaySet = [];
        foreach ($holidays as $holiday) {
            $holidaySet[$holiday->date->toDateString()] = true;
        }

        $totalCalendarDays = 0;
        $weekendDays       = 0;
        $publicHolidayDays = 0;

        $carbonPeriod = CarbonPeriod::create($period->startDate, $period->endDate);

        foreach ($carbonPeriod as $day) {
            $totalCalendarDays++;

            if ($day->isWeekend()) {
                $weekendDays++;
            } elseif (isset($holidaySet[$day->toDateString()])) {
                $publicHolidayDays++;
            }
        }

        $workingDays = $totalCalendarDays - $weekendDays - $publicHolidayDays;

        return new WorkingDaysResult(
            totalCalendarDays: $totalCalendarDays,
            workingDays:       $workingDays,
            weekendDays:       $weekendDays,
            publicHolidayDays: $publicHolidayDays,
            holidays:          $holidays,
        );
    }

    /**
     * Returns working-hours statistics for a calendar month.
     * totalWorkingHours = workingDays × $hoursPerDay
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     * @throws \InvalidArgumentException if $month < 1 || $month > 12
     * @throws \InvalidArgumentException if $hoursPerDay < 1
     */
    public function workingHoursInMonth(int $year, int $month, int $hoursPerDay = 8): WorkingHoursResult
    {
        $this->validateYear($year);
        $this->validateMonth($month);
        $this->validateHoursPerDay($hoursPerDay);

        $daysResult = $this->workingDaysInMonth($year, $month);

        return new WorkingHoursResult(
            totalWorkingHours: $daysResult->workingDays * $hoursPerDay,
            workingDays:       $daysResult->workingDays,
            hoursPerDay:       $hoursPerDay,
        );
    }

    /**
     * Returns working-hours statistics for a full calendar year.
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     * @throws \InvalidArgumentException if $hoursPerDay < 1
     */
    public function workingHoursInYear(int $year, int $hoursPerDay = 8): WorkingHoursResult
    {
        $this->validateYear($year);
        $this->validateHoursPerDay($hoursPerDay);

        $daysResult = $this->workingDaysInYear($year);

        return new WorkingHoursResult(
            totalWorkingHours: $daysResult->workingDays * $hoursPerDay,
            workingDays:       $daysResult->workingDays,
            hoursPerDay:       $hoursPerDay,
        );
    }

    /**
     * Returns working-hours statistics for an arbitrary date range.
     *
     * @throws \WorkingDays\Exception\InvalidDateRangeException if period end < start
     * @throws \InvalidArgumentException if $hoursPerDay < 1
     */
    public function workingHoursInPeriod(WorkPeriod $period, int $hoursPerDay = 8): WorkingHoursResult
    {
        $this->validateHoursPerDay($hoursPerDay);

        $daysResult = $this->workingDaysInPeriod($period);

        return new WorkingHoursResult(
            totalWorkingHours: $daysResult->workingDays * $hoursPerDay,
            workingDays:       $daysResult->workingDays,
            hoursPerDay:       $hoursPerDay,
        );
    }

    /**
     * Returns all non-working holiday objects within the given period in chronological order.
     * Does NOT include plain weekends.
     *
     * @return Holiday[]
     * @throws \WorkingDays\Exception\InvalidDateRangeException if period end < start
     */
    public function holidaysInPeriod(WorkPeriod $period): array
    {
        return $this->holidayResolver->resolve($period, $this->governmentDaysOff);
    }

    /**
     * Returns the internal HolidayResolver for use by DeadlineCalculator.
     */
    public function getHolidayResolver(): HolidayResolver
    {
        return $this->holidayResolver;
    }

    /**
     * Returns the government days off list.
     *
     * @return CarbonImmutable[]
     */
    public function getGovernmentDaysOff(): array
    {
        return $this->governmentDaysOff;
    }

    private function validateYear(int $year): void
    {
        if ($year < 2000 || $year > 2100) {
            throw new \InvalidArgumentException(
                "Year {$year} is outside the supported range 2000–2100."
            );
        }
    }

    private function validateMonth(int $month): void
    {
        if ($month < 1 || $month > 12) {
            throw new \InvalidArgumentException(
                "Month {$month} is outside the valid range 1–12."
            );
        }
    }

    private function validateHoursPerDay(int $hoursPerDay): void
    {
        if ($hoursPerDay < 1) {
            throw new \InvalidArgumentException(
                "Hours per day must be at least 1, got {$hoursPerDay}."
            );
        }
    }
}

