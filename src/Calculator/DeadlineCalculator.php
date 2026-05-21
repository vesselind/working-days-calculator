<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Calculator;

use Carbon\CarbonImmutable;
use Vesselind\WorkingDaysCalculator\Model\Deadline;
use Vesselind\WorkingDaysCalculator\Model\TermUnit;

/**
 * Computes legal deadlines per Bulgarian Civil Procedural Code art. 60.
 *
 * If the raw expiry falls on a non-working day, the resolved expiry is advanced
 * to the next working day.
 */
final class DeadlineCalculator
{
    public function __construct(
        private readonly WorkingDaysCalculator $calculator,
    ) {}

    /**
     * Calculates a legal deadline from $startDate with the given term.
     *
     * Term semantics per CPC art. 60:
     *   Day   — expiry = $startDate + $termLength days
     *   Week  — expiry = $startDate + ($termLength × 7) days
     *   Month — expiry = same day in target month; last day of month if shorter
     *   Year  — expiry = same day+month in target year; Feb 28 if no Feb 29
     *
     * @throws \InvalidArgumentException if $termLength < 1
     */
    public function calculate(
        CarbonImmutable $startDate,
        TermUnit        $termUnit,
        int             $termLength,
    ): Deadline {
        if ($termLength < 1) {
            throw new \InvalidArgumentException(
                "Term length must be at least 1, got {$termLength}."
            );
        }

        $rawExpiry = match ($termUnit) {
            TermUnit::Day   => $startDate->addDays($termLength),
            TermUnit::Week  => $startDate->addDays($termLength * 7),
            TermUnit::Month => $startDate->addMonthsNoOverflow($termLength),
            TermUnit::Year  => $startDate->addYearsNoOverflow($termLength),
        };

        $resolvedExpiry = $this->advanceToWorkingDay($rawExpiry);

        return new Deadline(
            startDate:      $startDate,
            termUnit:       $termUnit,
            termLength:     $termLength,
            rawExpiry:      $rawExpiry,
            resolvedExpiry: $resolvedExpiry,
        );
    }

    /**
     * If $date is not a working day, advance to the next working day.
     * Maximum ~14 iterations covers any conceivable holiday cluster.
     */
    private function advanceToWorkingDay(CarbonImmutable $date): CarbonImmutable
    {
        $resolver   = $this->calculator->getHolidayResolver();
        $govDaysOff = $this->calculator->getGovernmentDaysOff();

        $candidate = $date;
        $attempts  = 0;

        while (!$resolver->isWorkingDay($candidate, $govDaysOff)) {
            $candidate = $candidate->addDay();
            $attempts++;

            if ($attempts > 30) {
                break; // Safety brake — should never be needed
            }
        }

        return $candidate;
    }
}

