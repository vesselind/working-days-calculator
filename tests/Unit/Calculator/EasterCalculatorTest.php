<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Unit\Calculator;

use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Calculator\EasterCalculator;

class EasterCalculatorTest extends TestCase
{
    private EasterCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new EasterCalculator();
    }

    public function testEaster2025(): void
    {
        $easter = $this->calculator->forYear(2025);
        $this->assertSame('2025-04-20', $easter->toDateString());
    }

    public function testEaster2026(): void
    {
        $easter = $this->calculator->forYear(2026);
        // Meeus/Julian: Julian March 30, 2026 + 13 days = April 12, 2026
        $this->assertSame('2026-04-12', $easter->toDateString());
    }

    public function testEaster2000(): void
    {
        $easter = $this->calculator->forYear(2000);
        $this->assertSame('2000-04-30', $easter->toDateString());
    }

    public function testEaster2100(): void
    {
        $easter = $this->calculator->forYear(2100);
        // 2100 is not a Gregorian leap year; Julian-Gregorian difference = +14 days
        // Julian April 18, 2100 + 14 days = May 2, 2100
        $this->assertSame('2100-05-02', $easter->toDateString());
    }

    public function testThrowsForYear1999(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->forYear(1999);
    }

    public function testThrowsForYear2101(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->forYear(2101);
    }

    // T028: Full sweep dataset — at least 20 verified anchor dates across 2000–2100
    // Reference: http://5ko.free.fr/bg/easter.php
    public function testEasterSweep(): void
    {
        $expected = [
            2000 => '2000-04-30',
            2001 => '2001-04-15',
            2002 => '2002-05-05',
            2003 => '2003-04-27',
            2004 => '2004-04-11',
            2005 => '2005-05-01',
            2006 => '2006-04-23',
            2007 => '2007-04-08',
            2008 => '2008-04-27',
            2009 => '2009-04-19',
            2010 => '2010-04-04',
            2015 => '2015-04-12',
            2019 => '2019-04-28',
            2020 => '2020-04-19',
            2021 => '2021-05-02',
            2022 => '2022-04-24',
            2023 => '2023-04-16',
            2024 => '2024-05-05',
            2025 => '2025-04-20',
            2026 => '2026-04-12',
            2027 => '2027-05-02',
            2028 => '2028-04-16',
            2029 => '2029-04-08',
            2030 => '2030-04-28',
            2050 => '2050-04-17',
            2099 => '2099-04-12',
            2100 => '2100-05-02',
        ];

        foreach ($expected as $year => $expectedDate) {
            $actual = $this->calculator->forYear($year);
            $this->assertSame(
                $expectedDate,
                $actual->toDateString(),
                "Easter {$year}: expected {$expectedDate}, got {$actual->toDateString()}"
            );
        }
    }
}

