<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Calculator;

use Carbon\CarbonImmutable;
use Vesselind\WorkingDaysCalculator\Model\MonthAnchor;
use Vesselind\WorkingDaysCalculator\Model\TermUnit;
use Vesselind\WorkingDaysCalculator\Model\ZzdDeadline;

/**
 * Computes legal terms and deadlines per Bulgarian Law of Obligations (ЗЗД art. 72).
 *
 * Rules implemented (ЗЗД art. 72):
 *
 *   §1 — Month terms: expire on the same calendar day in the target month;
 *         if that month has no such day, expire on its last day.
 *
 *   §1 — Week terms: expire on the same weekday in the last week.
 *
 *   §2 — Day terms: the day of the triggering event is NOT counted;
 *         the term expires at the end of the last day.
 *
 *   §2 — If the last day is a non-working day (неприсъствен ден), the term ends
 *         on the first following working day (присъствен ден).
 *
 *   §3 — Backward day terms: when a term expires a certain number of days BEFORE
 *         a known date, NEITHER that date NOR the expiry day is counted.
 *
 *   §5 — Named month anchors:
 *         beginning of month = 1st, middle of month = 15th, end of month = last day.
 */
final class ZzdDeadlineCalculator
{
    public function __construct(
        private readonly WorkingDaysCalculator $calculator,
    ) {}

    /**
     * Calculates a forward deadline from $startDate per ЗЗД art. 72.
     *
     * The day of $startDate (the triggering event) is NOT counted.
     *
     * Term semantics:
     *   Day   — expiry = $startDate + $termLength days
     *   Week  — expiry = $startDate + $termLength weeks (same weekday)
     *   Month — expiry = same calendar day $termLength months later;
     *           clamps to the last day of the target month if it is shorter
     *   Year  — expiry = same day+month $termLength years later; Feb 28 if no Feb 29
     *
     * @throws \InvalidArgumentException if $termLength < 1
     */
    public function calculate(
        CarbonImmutable $startDate,
        TermUnit        $termUnit,
        int             $termLength,
    ): ZzdDeadline {
        if ($termLength < 1) {
            throw new \InvalidArgumentException(
                "Term length must be at least 1, got {$termLength}."
            );
        }

        $rawExpiry = match ($termUnit) {
            TermUnit::Day   => $startDate->addDays($termLength),
            TermUnit::Week  => $startDate->addWeeks($termLength),
            TermUnit::Month => $startDate->addMonthsNoOverflow($termLength),
            TermUnit::Year  => $startDate->addYearsNoOverflow($termLength),
        };

        $resolvedExpiry = $this->advanceToWorkingDay($rawExpiry);

        return new ZzdDeadline(
            referenceDate:  $startDate,
            termUnit:       $termUnit,
            termLength:     $termLength,
            rawExpiry:      $rawExpiry,
            resolvedExpiry: $resolvedExpiry,
        );
    }

    /**
     * Calculates a backward deadline: the term expires $termLength days BEFORE $targetDate.
     *
     * Per ЗЗД art. 72 para. 3: "когато срокът изтича определено число дни преди известен ден,
     * този ден, както и денят на изтичането на срока не се броят."
     *
     * This means neither the target date nor the expiry date is counted; only the days
     * strictly between them are counted. For $termLength = N and target = T:
     *   rawExpiry = T − N − 1  (so that exactly N days lie strictly between expiry and target)
     *
     * If the raw expiry falls on a non-working day it is advanced to the next working day.
     *
     * Note: art. 72 §3 is defined only for day terms. Use calculate() with subtraction
     *       for month/week/year backward scenarios.
     *
     * @throws \InvalidArgumentException if $termLength < 1
     */
    public function calculateBackward(
        CarbonImmutable $targetDate,
        int             $termLength,
    ): ZzdDeadline {
        if ($termLength < 1) {
            throw new \InvalidArgumentException(
                "Term length must be at least 1, got {$termLength}."
            );
        }

        // Neither endpoint is counted → days strictly between expiry and target = termLength
        // targetDate − rawExpiry − 1 = termLength  →  rawExpiry = targetDate − (termLength + 1)
        $rawExpiry      = $targetDate->subDays($termLength + 1);
        $resolvedExpiry = $this->advanceToWorkingDay($rawExpiry);

        return new ZzdDeadline(
            referenceDate:  $targetDate,
            termUnit:       TermUnit::Day,
            termLength:     $termLength,
            rawExpiry:      $rawExpiry,
            resolvedExpiry: $resolvedExpiry,
        );
    }

    /**
     * Resolves a named month anchor to a concrete date in the same month as $date.
     *
     * ЗЗД art. 72 para. 5:
     *   Beginning of month (начало на месеца) = 1st day
     *   Middle of month    (среда на месеца)  = 15th day
     *   End of month       (край на месеца)   = last day
     */
    public function resolveMonthAnchor(CarbonImmutable $date, MonthAnchor $anchor): CarbonImmutable
    {
        return match ($anchor) {
            MonthAnchor::Beginning => $date->startOfMonth()->startOfDay(),
            MonthAnchor::Middle    => $date->setDay(15)->startOfDay(),
            MonthAnchor::End       => $date->endOfMonth()->startOfDay(),
        };
    }

    /**
     * If $date is a non-working day (неприсъствен ден), advance to the first following
     * working day (присъствен ден) per ЗЗД art. 72 para. 2.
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

