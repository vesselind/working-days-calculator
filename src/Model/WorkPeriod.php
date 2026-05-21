<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

use Carbon\CarbonImmutable;
use Vesselind\WorkingDaysCalculator\Exception\InvalidDateRangeException;

final readonly class WorkPeriod
{
    public function __construct(
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
    ) {
        if ($endDate->lt($startDate)) {
            throw new InvalidDateRangeException(
                sprintf(
                    'End date %s must be on or after start date %s',
                    $endDate->toDateString(),
                    $startDate->toDateString()
                )
            );
        }
    }

    /**
     * Factory: convenience for (year, month) ranges.
     */
    public static function forMonth(int $year, int $month): self
    {
        $start = CarbonImmutable::createFromDate($year, $month, 1)->startOfDay();
        $end   = $start->endOfMonth()->startOfDay();

        return new self($start, $end);
    }

    /**
     * Factory: convenience for full-year ranges.
     */
    public static function forYear(int $year): self
    {
        $start = CarbonImmutable::createFromDate($year, 1, 1)->startOfDay();
        $end   = CarbonImmutable::createFromDate($year, 12, 31)->startOfDay();

        return new self($start, $end);
    }
}

