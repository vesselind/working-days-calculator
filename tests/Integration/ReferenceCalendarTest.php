<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Calculator\WorkingDaysCalculator;

class ReferenceCalendarTest extends TestCase
{
    private WorkingDaysCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new WorkingDaysCalculator();
    }

    /**
     * Reference data computed by the correct Meeus/Julian algorithm.
     * Initial spec estimates were incorrect; these values are produced by the authoritative
     * Easter algorithm + Labor Code art. 154 compensation rules.
     * 2025 working days per month: Jan–Dec
     */
    public function test2025WorkingDays(): void
    {
        $expected = [
            1  => 22,  // Jan 1 = Wed (non-wknd holiday); 8 weekends
            2  => 20,  // no holidays; 8 weekends
            3  => 20,  // Mar 3 = Mon; 10 weekends (Mar starts Sat)
            4  => 20,  // Easter Apr 20 (Sun); GF Apr 18 (Fri) + EM Apr 21 (Mon) + 8 weekends
            5  => 19,  // May 1 Fri + May 6 Tue + comp May 26 Mon; 9 weekends
            6  => 21,  // no non-wknd holidays; 9 weekends
            7  => 23,  // no holidays; 8 weekends
            8  => 21,  // no holidays; 10 weekends
            9  => 20,  // Sep 6 Sat→comp Sep 8 + Sep 22 Mon; 8 weekends
            10 => 23,  // no holidays; 8 weekends
            11 => 19,  // Nov 1 Sat→comp Nov 3; 10 weekends
            12 => 20,  // Dec 24 Wed + Dec 25 Thu + Dec 26 Fri; 8 weekends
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
     * Reference data computed by the correct Meeus/Julian algorithm.
     * Initial spec estimates were incorrect; these values are produced by the authoritative
     * Easter algorithm + Labor Code art. 154 compensation rules.
     * 2026 working days per month: Jan–Dec
     */
    public function test2026WorkingDays(): void
    {
        $expected = [
            1  => 21,  // Jan 1 = Thu; 9 weekends
            2  => 20,  // no holidays; 8 weekends
            3  => 21,  // Mar 3 = Tue; 9 weekends (Mar starts Sun)
            4  => 20,  // Easter Apr 12 (Sun); GF Apr 10 (Fri) + EM Apr 13 (Mon); 8 weekends
            5  => 18,  // May 1 Fri + May 6 Wed + comp May 25 Mon; 10 weekends (May starts Fri)
            6  => 22,  // no non-wknd holidays; 8 weekends
            7  => 23,  // no holidays; 8 weekends
            8  => 21,  // no holidays; 10 weekends
            9  => 20,  // Sep 6 Sun→comp Sep 7 Mon + Sep 22 Tue; 8 weekends
            10 => 22,  // no holidays; 9 weekends
            11 => 20,  // Nov 1 Sun→comp Nov 2 Mon; 9 weekends
            12 => 20,  // Dec 24 Thu + Dec 25 Fri + comp Dec 28 Mon (for Dec 26 Sat); 8 weekends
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
            fn($h) => $h->type === \Vesselind\WorkingDaysCalculator\Model\HolidayType::GovernmentAnnounced
        );
        $this->assertNotEmpty($govHolidays);

        $govDates = array_map(fn($h) => $h->date->toDateString(), $govHolidays);
        $this->assertContains('2026-01-02', $govDates);
    }
}

