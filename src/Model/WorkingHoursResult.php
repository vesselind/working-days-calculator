<?php

declare(strict_types=1);

namespace WorkingDays\Model;

final class WorkingHoursResult
{
    public function __construct(
        public readonly int $totalWorkingHours,
        public readonly int $workingDays,
        public readonly int $hoursPerDay,
    ) {}
}

