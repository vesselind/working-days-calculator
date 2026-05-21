<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Resolver;

use Carbon\CarbonImmutable;
use Vesselind\WorkingDaysCalculator\Calculator\EasterCalculator;
use Vesselind\WorkingDaysCalculator\Model\Holiday;
use Vesselind\WorkingDaysCalculator\Model\HolidayType;
use Vesselind\WorkingDaysCalculator\Model\WorkPeriod;

/**
 * Resolves all non-working holiday days for a given WorkPeriod.
 *
 * Produces (in chronological order):
 *   - 11 fixed Bulgarian public holidays (Labor Code art. 154 §1)
 *   - 4 Orthodox Easter holidays (Good Friday, Holy Saturday, Easter Sunday, Easter Monday)
 *   - Compensation days (art. 154 §2, weekend-shift rule)
 *   - Government-announced ad-hoc days off (art. 154 §3)
 */
final class HolidayResolver
{
    /**
     * Canonical fixed holidays: [month, day, Bulgarian name]
     */
    private const FIXED_HOLIDAYS = [
        [1,  1,  'Нова година'],
        [3,  3,  'Национален празник — Освобождение'],
        [5,  1,  'Ден на труда и международната работническа солидарност'],
        [5,  6,  'Гергьовден — Ден на храбростта и на БА'],
        [5,  24, 'Ден на Кирил и Методий и на бълг. просвета и култура'],
        [9,  6,  'Ден на Съединението'],
        [9,  22, 'Ден на Независимостта'],
        [11, 1,  'Ден на народните будители'],
        [12, 24, 'Бъдни вечер'],
        [12, 25, 'Рождество Христово'],
        [12, 26, 'Рождество Христово — 2-ри ден'],
    ];

    public function __construct(
        private readonly EasterCalculator      $easterCalculator,
        private readonly CompensationDayResolver $compensationDayResolver,
    ) {}

    /**
     * Returns all Holiday objects within the given period in chronological order.
     *
     * @param  WorkPeriod          $period
     * @param  CarbonImmutable[]   $governmentDaysOff
     * @return Holiday[]
     */
    public function resolve(WorkPeriod $period, array $governmentDaysOff = []): array
    {
        $startYear = (int) $period->startDate->year;
        $endYear   = (int) $period->endDate->year;

        // Collect all holidays indexed by date string to handle deduplication
        /** @var array<string, Holiday> $holidayMap */
        $holidayMap = [];

        for ($year = $startYear; $year <= $endYear; $year++) {
            $this->resolveYearHolidays($year, $holidayMap);
        }

        // Government-announced days off: add if not already non-working
        foreach ($governmentDaysOff as $govDate) {
            $key = $govDate->toDateString();
            if (!isset($holidayMap[$key])) {
                $holidayMap[$key] = new Holiday(
                    $govDate,
                    'Неработен ден (правителствено решение)',
                    HolidayType::GovernmentAnnounced
                );
            }
        }

        // Filter to dates within the period and sort chronologically
        $result = [];
        foreach ($holidayMap as $holiday) {
            if (
                $holiday->date->gte($period->startDate)
                && $holiday->date->lte($period->endDate)
            ) {
                $result[] = $holiday;
            }
        }

        usort($result, fn(Holiday $a, Holiday $b) => $a->date->timestamp <=> $b->date->timestamp);

        return $result;
    }

    /**
     * Check if a given date is a working day (not weekend, not any holiday type).
     *
     * @param  CarbonImmutable    $date
     * @param  CarbonImmutable[]  $governmentDaysOff
     */
    public function isWorkingDay(CarbonImmutable $date, array $governmentDaysOff = []): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        $year   = (int) $date->year;
        $period = new WorkPeriod($date, $date);
        $holidays = $this->resolve($period, $governmentDaysOff);

        return count($holidays) === 0;
    }

    /**
     * Populates $holidayMap with all holidays for the given year.
     *
     * @param  int                         $year
     * @param  array<string, Holiday>      $holidayMap  Modified in-place
     */
    private function resolveYearHolidays(int $year, array &$holidayMap): void
    {
        // 1. Fixed holidays
        $fixedDates = [];
        foreach (self::FIXED_HOLIDAYS as [$month, $day, $name]) {
            $date = CarbonImmutable::createFromDate($year, $month, $day)->startOfDay();
            $key  = $date->toDateString();
            $holidayMap[$key] = new Holiday($date, $name, HolidayType::Fixed);
            $fixedDates[]     = $date;
        }

        // 2. Easter holidays (never subject to compensation rule)
        $easter       = $this->easterCalculator->forYear($year);
        $easterDays   = [
            [$easter->subDays(2), 'Разпети петък'],        // Good Friday
            [$easter->subDays(1), 'Велика събота'],         // Holy Saturday
            [$easter,             'Великден'],              // Easter Sunday
            [$easter->addDays(1), 'Велики понеделник'], // Easter Monday
        ];

        $easterDates = [];
        foreach ($easterDays as [$date, $name]) {
            $key = $date->toDateString();
            $holidayMap[$key] = new Holiday($date, $name, HolidayType::OrthodoxEaster);
            $easterDates[]    = $date;
        }

        // 3. Compensation days (based on fixed holidays; Easter dates are also blocked
        //    so compensation days are never silently dropped by a colliding Easter holiday)
        $compensationDates = $this->compensationDayResolver->resolveForYear($year, $fixedDates, $easterDates);
        foreach ($compensationDates as $date) {
            $key = $date->toDateString();
            // Only add if not already a fixed or Easter holiday
            if (!isset($holidayMap[$key])) {
                $holidayMap[$key] = new Holiday(
                    $date,
                    'Почивен ден (компенсация)',
                    HolidayType::Compensation
                );
            }
        }
    }
}

