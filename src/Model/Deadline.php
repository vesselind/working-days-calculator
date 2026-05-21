<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

use Carbon\CarbonImmutable;

final class Deadline
{
    public function __construct(
        public readonly CarbonImmutable $startDate,
        public readonly TermUnit        $termUnit,
        public readonly int             $termLength,
        public readonly CarbonImmutable $rawExpiry,
        public readonly CarbonImmutable $resolvedExpiry,
    ) {}
}

