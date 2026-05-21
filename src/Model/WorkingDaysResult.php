<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

final class WorkingDaysResult
{
    public function __construct(
        public readonly int   $totalCalendarDays,
        public readonly int   $workingDays,
        public readonly int   $weekendDays,
        public readonly int   $publicHolidayDays,
        /** @var Holiday[] */
        public readonly array $holidays,
    ) {}
}

