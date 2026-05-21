<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

use Carbon\CarbonImmutable;

/**
 * Result of a deadline or term calculation per Bulgarian Law of Obligations (ЗЗД art. 72).
 *
 * For forward calculations:  $referenceDate is the start date (day of the triggering event).
 * For backward calculations: $referenceDate is the target date (the "известен ден").
 */
final class ZzdDeadline
{
    public function __construct(
        public readonly CarbonImmutable $referenceDate,
        public readonly TermUnit        $termUnit,
        public readonly int             $termLength,
        public readonly CarbonImmutable $rawExpiry,
        public readonly CarbonImmutable $resolvedExpiry,
    ) {}
}

