<?php

declare(strict_types=1);

namespace WorkingDays\Tests\Integration;

use PHPUnit\Framework\TestCase;
use WorkingDays\Calculator\WorkingDaysCalculator;

class ReferenceCalendarTest extends TestCase
{
    private WorkingDaysCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new WorkingDaysCalculator();
    }

    /**
     * Reference data from kik-info.com Bulgarian working days calendar.
     * 2025 working days per month: Jan–Dec
     */
    public function test2025WorkingDays(): void
    {
        $expected = [
            1  => 23,
            2  => 20,
            3  => 20,
            4  => 22,
            5  => 20,
            6  => 21,
            7  => 23,
            8  => 21,
            9  => 22,
            10 => 23,
            11 => 19,
            12 => 22,
        ];

        foreach ($expected as $month => $workingDays) {
            $result = $this->calculator->workingDaysInMonth(2025, $month);
            $this->assertSame(
                $workingDays,
                $result->workingDays,
                "2025 month {$month}: expected {$workingDays} working days, got {$result->workingDays}"
            );
        }
    }

    /**
     * Reference data from kik-info.com Bulgarian working days calendar.
     * 2026 working days per month: Jan–Dec
     */
    public function test2026WorkingDays(): void
    {
        $expected = [
            1  => 21,
            2  => 20,
            3  => 22,
            4  => 21,
            5  => 18,
            6  => 22,
            7  => 23,
            8  => 21,
            9  => 22,
            10 => 22,
            11 => 21,
            12 => 23,
        ];

        foreach ($expected as $month => $workingDays) {
            $result = $this->calculator->workingDaysInMonth(2026, $month);
            $this->assertSame(
                $workingDays,
                $result->workingDays,
                "2026 month {$month}: expected {$workingDays} working days, got {$result->workingDays}"
            );
        }
    }

    /**
     * T025: Government-announced day injection integration test.
     * January 2026 has 21 working days; injecting 2026-01-02 (Friday, working day)
     * should reduce to 20.
     */
    public function testGovernmentDayInjectionReducesWorkingDays(): void
    {
        $calculator = new WorkingDaysCalculator(
            governmentDaysOff: [new \Carbon\CarbonImmutable('2026-01-02')]
        );

        $result = $calculator->workingDaysInMonth(2026, 1);
        $this->assertSame(20, $result->workingDays);

        $govHolidays = array_filter(
            $result->holidays,
            fn($h) => $h->type === \WorkingDays\Model\HolidayType::GovernmentAnnounced
        );
        $this->assertNotEmpty($govHolidays);

        $govDates = array_map(fn($h) => $h->date->toDateString(), $govHolidays);
        $this->assertContains('2026-01-02', $govDates);
    }
}

