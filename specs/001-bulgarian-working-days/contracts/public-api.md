# Public API Contract: Bulgarian Working Days PHP Library

**Feature**: `001-bulgarian-working-days`
**Phase**: 1 — Design
**Date**: 2025-07-17
**Namespace root**: `WorkingDays\`

---

## Overview

This document defines the complete public-facing PHP API surface of the library. All methods are typed using PHP 8.2+ strict types. No associative arrays appear in any method signature (Constitution Principle III). All enum parameters use `BackedEnum` types (Principle IV).

---

## Entry-Point Classes

### `WorkingDays\Calculator\WorkingDaysCalculator`

The main entry point for all working-day and working-hours calculations.

```php
namespace WorkingDays\Calculator;

use Carbon\CarbonImmutable;
use WorkingDays\Model\WorkPeriod;
use WorkingDays\Model\WorkingDaysResult;
use WorkingDays\Model\WorkingHoursResult;
use WorkingDays\Model\Holiday;

final class WorkingDaysCalculator
{
    /**
     * @param CarbonImmutable[] $governmentDaysOff
     *   Optional list of government-announced ad-hoc non-working days (art. 154 §3).
     *   Duplicate dates (already a weekend or existing holiday) are silently deduplicated.
     */
    public function __construct(
        array $governmentDaysOff = [],
    ) {}

    /**
     * Returns working-day statistics for a calendar month.
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     * @throws \InvalidArgumentException if $month < 1 || $month > 12
     */
    public function workingDaysInMonth(int $year, int $month): WorkingDaysResult {}

    /**
     * Returns working-day statistics for a full calendar year.
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     */
    public function workingDaysInYear(int $year): WorkingDaysResult {}

    /**
     * Returns working-day statistics for an arbitrary date range (both ends inclusive).
     *
     * @throws \WorkingDays\Exception\InvalidDateRangeException if period end < start
     */
    public function workingDaysInPeriod(WorkPeriod $period): WorkingDaysResult {}

    /**
     * Returns working-hours statistics for a calendar month.
     * totalWorkingHours = workingDays × $hoursPerDay
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     * @throws \InvalidArgumentException if $month < 1 || $month > 12
     * @throws \InvalidArgumentException if $hoursPerDay < 1
     */
    public function workingHoursInMonth(int $year, int $month, int $hoursPerDay = 8): WorkingHoursResult {}

    /**
     * Returns working-hours statistics for a full calendar year.
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     * @throws \InvalidArgumentException if $hoursPerDay < 1
     */
    public function workingHoursInYear(int $year, int $hoursPerDay = 8): WorkingHoursResult {}

    /**
     * Returns working-hours statistics for an arbitrary date range.
     *
     * @throws \WorkingDays\Exception\InvalidDateRangeException if period end < start
     * @throws \InvalidArgumentException if $hoursPerDay < 1
     */
    public function workingHoursInPeriod(WorkPeriod $period, int $hoursPerDay = 8): WorkingHoursResult {}

    /**
     * Returns all non-working holiday objects within the given period.
     * Does NOT include plain weekends (those are in WorkingDaysResult->weekendDays).
     * Ordered chronologically by date.
     *
     * @return Holiday[]
     * @throws \WorkingDays\Exception\InvalidDateRangeException if period end < start
     */
    public function holidaysInPeriod(WorkPeriod $period): array {}
}
```

---

### `WorkingDays\Calculator\EasterCalculator`

Computes Orthodox Easter Sunday for any year using the Meeus/Julian algorithm.

```php
namespace WorkingDays\Calculator;

use Carbon\CarbonImmutable;

final class EasterCalculator
{
    /**
     * Returns Orthodox Easter Sunday for the given year.
     * Algorithm: Meeus/Julian with Gregorian correction (+13 days, valid 1900–2099).
     *
     * @throws \InvalidArgumentException if $year < 2000 || $year > 2100
     */
    public function forYear(int $year): CarbonImmutable {}
}
```

---

### `WorkingDays\Calculator\DeadlineCalculator`

Computes legal deadlines per Bulgarian Civil Procedural Code art. 60.

```php
namespace WorkingDays\Calculator;

use Carbon\CarbonImmutable;
use WorkingDays\Model\Deadline;
use WorkingDays\Model\TermUnit;

final class DeadlineCalculator
{
    /**
     * @param WorkingDaysCalculator $calculator
     *   Used to resolve whether a candidate expiry date is a working day.
     *   Pass a pre-configured instance if government-announced days off must
     *   also be respected in deadline resolution.
     */
    public function __construct(
        WorkingDaysCalculator $calculator,
    ) {}

    /**
     * Calculates a legal deadline from $startDate with the given term.
     *
     * Term semantics per CPC art. 60:
     *   Day   — counts from the day AFTER $startDate; expiry = $startDate + $termLength days
     *   Week  — expiry = $startDate + ($termLength × 7) days
     *   Month — expiry = same day in target month; uses last day if target month is shorter
     *   Year  — expiry = same day+month in target year; Feb 29 → Feb 28 in non-leap year
     *
     * If the raw expiry falls on a non-working day, $resolvedExpiry advances to the
     * next working day (may span multiple non-working days, e.g., holiday cluster).
     *
     * @throws \InvalidArgumentException if $termLength < 1
     * @throws \InvalidArgumentException if computed year is outside 2000–2100
     */
    public function calculate(
        CarbonImmutable $startDate,
        TermUnit        $termUnit,
        int             $termLength,
    ): Deadline {}
}
```

---

## Model Classes (returned by the API)

### `WorkingDays\Model\WorkingDaysResult`

```php
final class WorkingDaysResult
{
    public function __construct(
        public readonly int   $totalCalendarDays,   // All days in the period
        public readonly int   $workingDays,          // Days that are neither weekend nor holiday
        public readonly int   $weekendDays,          // Saturday + Sunday count
        public readonly int   $publicHolidayDays,    // Non-weekend holiday days (all HolidayType variants)
        /** @var Holiday[] */
        public readonly array $holidays,             // Ordered list of Holiday objects
    ) {}
}
```

**Invariant**: `workingDays + weekendDays + publicHolidayDays === totalCalendarDays`

---

### `WorkingDays\Model\WorkingHoursResult`

```php
final class WorkingHoursResult
{
    public function __construct(
        public readonly int $totalWorkingHours,  // workingDays × hoursPerDay
        public readonly int $workingDays,
        public readonly int $hoursPerDay,
    ) {}
}
```

---

### `WorkingDays\Model\Holiday`

```php
final class Holiday
{
    public function __construct(
        public readonly CarbonImmutable $date,
        public readonly string          $name,    // Bulgarian display name
        public readonly HolidayType     $type,
    ) {}
}
```

---

### `WorkingDays\Model\WorkPeriod`

```php
final class WorkPeriod
{
    public function __construct(
        public readonly CarbonImmutable $startDate,
        public readonly CarbonImmutable $endDate,
    ) {} // throws InvalidDateRangeException if endDate < startDate

    public static function forMonth(int $year, int $month): self {}
    public static function forYear(int $year): self {}
}
```

---

### `WorkingDays\Model\Deadline`

```php
final class Deadline
{
    public function __construct(
        public readonly CarbonImmutable $startDate,
        public readonly TermUnit        $termUnit,
        public readonly int             $termLength,
        public readonly CarbonImmutable $rawExpiry,       // Before working-day adjustment
        public readonly CarbonImmutable $resolvedExpiry,  // Final deadline (≥ rawExpiry)
    ) {}
}
```

---

## Enumerations

### `WorkingDays\Model\HolidayType`

```php
enum HolidayType: string
{
    case Fixed               = 'fixed';
    case Compensation        = 'compensation';
    case OrthodoxEaster      = 'orthodox_easter';
    case GovernmentAnnounced = 'government_announced';
}
```

### `WorkingDays\Model\TermUnit`

```php
enum TermUnit: string
{
    case Year  = 'year';
    case Month = 'month';
    case Week  = 'week';
    case Day   = 'day';
}
```

---

## Exceptions

### `WorkingDays\Exception\InvalidDateRangeException`

Thrown when `WorkPeriod` is constructed with `endDate < startDate`.

```php
namespace WorkingDays\Exception;

final class InvalidDateRangeException extends \InvalidArgumentException {}
```

Message format: `"End date {endDate} must be on or after start date {startDate}"`

---

## Behavioural Contracts

### Working-Day Definition

A calendar day is a **working day** if and only if all of the following are true:

1. It is not a Saturday or Sunday.
2. It is not a fixed Bulgarian public holiday (art. 154 §1) for its year.
3. It is not a compensation day generated by the weekend-shift rule (art. 154 §2) for its year.
4. It is not one of the four Orthodox Easter holidays for its year.
5. It is not in the `$governmentDaysOff` list provided to `WorkingDaysCalculator`.

### Government Days Off De-duplication Contract

Injecting a date that already qualifies as non-working under rules 1–4 above has **no additional effect** on working-day counts. The `publicHolidayDays` count does **not** increase for such a date.

### Deadline Day Counting Contract

For `TermUnit::Day`, counting starts from the day **after** `$startDate`. A `$termLength` of 1 day with `$startDate = 2025-01-01` produces `rawExpiry = 2025-01-02`.

### Compensation Day Exclusivity Contract

Easter holidays (Good Friday, Holy Saturday, Easter Sunday, Easter Monday) are **never** subject to the weekend-shift compensation rule, regardless of the day of the week on which they fall.

### Result Immutability Contract

All model objects are `final` and all properties are `readonly`. No method on any model class mutates state. New instances must be constructed for different inputs.

---

## API Versioning

| Version | Changes |
|---------|---------|
| 1.0.0 | Initial release: all methods documented above |

Breaking changes (method removal/signature change) require a **major version bump** (Constitution Governance §6).

