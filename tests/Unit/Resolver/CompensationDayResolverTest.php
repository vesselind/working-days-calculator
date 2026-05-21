<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Unit\Resolver;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Resolver\CompensationDayResolver;

class CompensationDayResolverTest extends TestCase
{
    private CompensationDayResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new CompensationDayResolver();
    }

    /**
     * 2027: Dec 25 (Sat) + Dec 26 (Sun) → compensation Mon Dec 27 + Tue Dec 28
     */
    public function testSatSundayPair2027(): void
    {
        $fixedHolidays = $this->getFixedHolidayDatesForYear(2027);
        $compensation  = $this->resolver->resolveForYear(2027, $fixedHolidays);

        $dates = array_map(fn(CarbonImmutable $d) => $d->toDateString(), $compensation);

        $this->assertContains('2027-12-27', $dates, 'Mon Dec 27 should be compensation day');
        $this->assertContains('2027-12-28', $dates, 'Tue Dec 28 should be compensation day');
    }

    /**
     * A year where a single fixed holiday falls on Saturday → one compensation day on following Mon.
     * Using 2022: Jan 1 = Saturday → compensation on Mon Jan 3
     */
    public function testSingleSaturdayHoliday(): void
    {
        // Jan 1, 2022 is Saturday
        $fixedHolidays = [CarbonImmutable::createFromDate(2022, 1, 1)];
        $compensation  = $this->resolver->resolveForYear(2022, $fixedHolidays);

        $dates = array_map(fn(CarbonImmutable $d) => $d->toDateString(), $compensation);
        $this->assertContains('2022-01-03', $dates, 'Jan 3 2022 (Mon) should be compensation day');
    }

    /**
     * A year where no fixed holiday falls on a weekend → empty result.
     * (Manufactured test: empty fixed holidays list)
     */
    public function testNoWeekendHolidays(): void
    {
        // Use only weekday dates: e.g., March 3, 2025 = Monday
        $fixedHolidays = [CarbonImmutable::createFromDate(2025, 3, 3)]; // Weekday
        $compensation  = $this->resolver->resolveForYear(2025, $fixedHolidays);

        $this->assertEmpty($compensation, 'No compensation days when holidays fall on weekdays');
    }

    /**
     * Easter holidays should NEVER be passed into this resolver.
     * Verifying that only fixed holidays are processed (contract constraint).
     */
    public function testEasterHolidaysNotPassedIn(): void
    {
        // Good Friday 2025: Apr 18 (Friday) — resolver should not cause errors,
        // but Easter holidays should not be in the fixed list per contract.
        // We simply verify non-weekend Easter doesn't produce compensation.
        $fixedHolidays = [CarbonImmutable::createFromDate(2025, 4, 18)]; // Friday — no compensation
        $compensation  = $this->resolver->resolveForYear(2025, $fixedHolidays);

        $this->assertEmpty($compensation);
    }

    /**
     * Helper: returns fixed holiday CarbonImmutable dates for a given year
     * using the canonical 11-holiday list.
     *
     * @return CarbonImmutable[]
     */
    private function getFixedHolidayDatesForYear(int $year): array
    {
        $holidays = [
            [1, 1], [3, 3], [5, 1], [5, 6], [5, 24],
            [9, 6], [9, 22], [11, 1], [12, 24], [12, 25], [12, 26],
        ];

        return array_map(
            fn($h) => CarbonImmutable::createFromDate($year, $h[0], $h[1])->startOfDay(),
            $holidays
        );
    }
}

