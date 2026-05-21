<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

use Carbon\CarbonImmutable;

final class Holiday
{
    public function __construct(
        public readonly CarbonImmutable $date,
        public readonly string          $name,
        public readonly HolidayType     $type,
    ) {}
}

