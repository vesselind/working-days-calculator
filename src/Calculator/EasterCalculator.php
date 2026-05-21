<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Calculator;

use Carbon\CarbonImmutable;

/**
 * Computes Orthodox Easter Sunday using the Meeus/Julian algorithm
 * with Julian-to-Gregorian correction (+13 days, valid for 1900–2099).
 */
final class EasterCalculator
{
    /**
     * Returns Orthodox Easter Sunday for the given year.
     *
     * Algorithm: Meeus/Julian with Gregorian correction (+13 days).
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     */
    public function forYear(int $year): CarbonImmutable
    {
        if ($year < 2000 || $year > 2100) {
            throw new \InvalidArgumentException(
                "Year {$year} is outside the supported range 2000–2100."
            );
        }

        $a = $year % 4;
        $b = $year % 7;
        $c = $year % 19;
        $d = (19 * $c + 15) % 30;
        $e = (2 * $a + 4 * $b - $d + 34) % 7;

        $month = (int) floor(($d + $e + 114) / 31);  // Julian month (3=Mar, 4=Apr)
        $day   = ($d + $e + 114) % 31 + 1;           // Julian day

        // Julian → Gregorian correction:
        // +13 days for years 1900–2099 (2100 is not a Gregorian leap year, so correction becomes +14)
        $offset = ($year === 2100) ? 14 : 13;

        $julian = CarbonImmutable::createFromDate($year, $month, $day)->startOfDay();

        return $julian->addDays($offset);
    }
}
