<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Resolver;

use Carbon\CarbonImmutable;

/**
 * Resolves Art. 154 §2 weekend-shift (compensation) non-working days for a given year.
 *
 * Easter holidays are NEVER passed into this resolver (excluded by contract).
 */
final class CompensationDayResolver
{
    /**
     * Returns the list of compensation non-working dates for the given year.
     *
     * @param  int                $year
     * @param  CarbonImmutable[]  $fixedHolidays  Fixed holidays only — no Easter holidays
     * @return CarbonImmutable[]
     */
    public function resolveForYear(int $year, array $fixedHolidays): array
    {
        // Build a set of fixed holiday date strings for quick lookup
        $fixedSet = [];
        foreach ($fixedHolidays as $holiday) {
            $fixedSet[$holiday->toDateString()] = true;
        }

        $compensationSet  = []; // indexed by date string to prevent duplicates
        $compensationDays = [];

        // Work through fixed holidays in chronological order
        $processed = [];

        $sorted = $fixedHolidays;
        usort($sorted, fn(CarbonImmutable $a, CarbonImmutable $b) => $a->timestamp <=> $b->timestamp);

        $i = 0;
        while ($i < count($sorted)) {
            $holiday = $sorted[$i];

            if (isset($processed[$holiday->toDateString()])) {
                $i++;
                continue;
            }

            if ($holiday->isSaturday()) {
                // Check if the next day (Sunday) is also a fixed holiday
                $nextDay     = $holiday->addDay();
                $nextDayKey  = $nextDay->toDateString();
                $nextIsFixed = isset($fixedSet[$nextDayKey]);

                if ($nextIsFixed) {
                    // Sat+Sun pair → Mon + Tue compensation
                    $mon = $holiday->addDays(2); // Monday
                    $tue = $holiday->addDays(3); // Tuesday

                    $mon = $this->resolveCompensationDay($mon, $fixedSet, $compensationSet);
                    if (!isset($compensationSet[$mon->toDateString()])) {
                        $compensationSet[$mon->toDateString()] = true;
                        $compensationDays[] = $mon;
                    }

                    $tue = $this->resolveCompensationDay($tue, $fixedSet, $compensationSet);
                    if (!isset($compensationSet[$tue->toDateString()])) {
                        $compensationSet[$tue->toDateString()] = true;
                        $compensationDays[] = $tue;
                    }

                    $processed[$holiday->toDateString()] = true;
                    $processed[$nextDayKey]              = true;
                } else {
                    // Saturday alone → next available working day
                    $comp = $this->nextAvailableWorkingDay($holiday->addDay(), $fixedSet, $compensationSet);
                    if (!isset($compensationSet[$comp->toDateString()])) {
                        $compensationSet[$comp->toDateString()] = true;
                        $compensationDays[] = $comp;
                    }
                    $processed[$holiday->toDateString()] = true;
                }
            } elseif ($holiday->isSunday()) {
                // Sunday → next available working day
                $comp = $this->nextAvailableWorkingDay($holiday->addDay(), $fixedSet, $compensationSet);
                if (!isset($compensationSet[$comp->toDateString()])) {
                    $compensationSet[$comp->toDateString()] = true;
                    $compensationDays[] = $comp;
                }
                $processed[$holiday->toDateString()] = true;
            }

            $i++;
        }

        usort($compensationDays, fn(CarbonImmutable $a, CarbonImmutable $b) => $a->timestamp <=> $b->timestamp);

        return $compensationDays;
    }

    /**
     * Finds the next available working day from $candidate:
     * - not Saturday, not Sunday
     * - not in $fixedSet
     * - not already in $compensationSet
     */
    private function nextAvailableWorkingDay(
        CarbonImmutable $candidate,
        array $fixedSet,
        array $compensationSet
    ): CarbonImmutable {
        while (
            $candidate->isWeekend()
            || isset($fixedSet[$candidate->toDateString()])
            || isset($compensationSet[$candidate->toDateString()])
        ) {
            $candidate = $candidate->addDay();
        }

        return $candidate;
    }

    /**
     * Resolves a specific target compensation day (Mon/Tue in Sat+Sun pair),
     * advancing if it is blocked by a fixed holiday or already assigned compensation day.
     */
    private function resolveCompensationDay(
        CarbonImmutable $candidate,
        array $fixedSet,
        array $compensationSet
    ): CarbonImmutable {
        return $this->nextAvailableWorkingDay($candidate, $fixedSet, $compensationSet);
    }
}

