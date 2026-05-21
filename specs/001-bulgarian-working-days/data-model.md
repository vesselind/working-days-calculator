# Data Model: Bulgarian Working Days PHP Library

**Feature**: `001-bulgarian-working-days`
**Phase**: 1 — Design
**Date**: 2025-07-17
**Namespace root**: `WorkingDays\`

---

## Overview

All data structures are immutable value objects or DTOs with declared `readonly` typed properties. No associative arrays appear in any public API or internal domain logic (Constitution Principle III). Bounded-set choices are modelled as PHP BackedEnums (Principle IV).

---

## Enumerations

### `WorkingDays\Model\HolidayType`

Classifies the origin of a non-working holiday day (FR-014).

```php
enum HolidayType: string
{
    case Fixed              = 'fixed';              // Art. 154 §1 Labor Code — statutory fixed date
    case Compensation       = 'compensation';       // Art. 154 §2 — shift of Fixed holiday from weekend
    case OrthodoxEaster     = 'orthodox_easter';    // Good Friday / Holy Saturday / Easter Sunday / Easter Monday
    case GovernmentAnnounced = 'government_announced'; // Art. 154 §3 — Council of Ministers ad-hoc decree
}
```

**Notes**:
- `Compensation` is a sub-category of `Fixed` logic but is given its own variant to allow consumers to distinguish compensation days in result lists.
- Easter holidays are never subject to the compensation shift rule; their type is always `OrthodoxEaster`.

---

### `WorkingDays\Model\TermUnit`

Specifies the unit for Civil Procedural Code art. 60 deadline terms (FR-014).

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

## Value Objects & DTOs

### `WorkingDays\Model\Holiday`

Represents a single non-working day with its classification. Immutable value object.

```php
final class Holiday
{
    public function __construct(
        public readonly CarbonImmutable $date,
        public readonly string          $name,
        public readonly HolidayType     $type,
    ) {}
}
```

**Field definitions**:

| Field | Type | Description |
|-------|------|-------------|
| `$date` | `CarbonImmutable` | The calendar date of the holiday |
| `$name` | `string` | Display name in Bulgarian (e.g., "Нова година") |
| `$type` | `HolidayType` | Classification of the holiday's legal origin |

**Validation**: None — `HolidayResolver` is responsible for constructing only valid instances.

**Relationships**: Many `Holiday` objects are produced by `HolidayResolver` for a given period; they are embedded in `WorkingDaysResult->holidays`.

---

### `WorkingDays\Model\WorkPeriod`

Defines a date range as input to calculation methods. Immutable value object.

```php
final class WorkPeriod
{
    public function __construct(
        public readonly CarbonImmutable $startDate,
        public readonly CarbonImmutable $endDate,
    ) {
        if ($endDate->lt($startDate)) {
            throw new InvalidDateRangeException(
                sprintf('End date %s must be on or after start date %s',
                    $endDate->toDateString(), $startDate->toDateString())
            );
        }
    }

    /** Factory: convenience for (year, month) ranges */
    public static function forMonth(int $year, int $month): self { ... }

    /** Factory: convenience for full-year ranges */
    public static function forYear(int $year): self { ... }
}
```

**Field definitions**:

| Field | Type | Description |
|-------|------|-------------|
| `$startDate` | `CarbonImmutable` | First day of the period (inclusive) |
| `$endDate` | `CarbonImmutable` | Last day of the period (inclusive) |

**Validation rule**: `endDate >= startDate`; throws `InvalidDateRangeException` otherwise (spec line 167).

---

### `WorkingDays\Model\WorkingDaysResult`

Encapsulates the complete output of a working-days calculation (FR-013). Immutable DTO.

```php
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
```

**Field definitions**:

| Field | Type | Description |
|-------|------|-------------|
| `$totalCalendarDays` | `int` | Total calendar days in the requested period |
| `$workingDays` | `int` | Days that are neither weekend nor any holiday type |
| `$weekendDays` | `int` | Count of Saturdays and Sundays in the period |
| `$publicHolidayDays` | `int` | Count of non-weekend days classified as any `HolidayType` (Fixed, Compensation, OrthodoxEaster, GovernmentAnnounced) |
| `$holidays` | `Holiday[]` | Ordered list of all non-working holiday objects in the period |

**Invariant**: `workingDays + weekendDays + publicHolidayDays === totalCalendarDays`

**Note on $holidays**: Includes only days classified as a `HolidayType`; weekends are counted in `$weekendDays` but are **not** included in `$holidays` unless they coincidentally fall on a `GovernmentAnnounced` day (which would be deduplicated).

---

### `WorkingDays\Model\WorkingHoursResult`

Encapsulates working-hours output (FR-004, FR-013). Immutable DTO.

```php
final class WorkingHoursResult
{
    public function __construct(
        public readonly int $totalWorkingHours,
        public readonly int $workingDays,
        public readonly int $hoursPerDay,
    ) {}
}
```

**Field definitions**:

| Field | Type | Description |
|-------|------|-------------|
| `$totalWorkingHours` | `int` | `workingDays × hoursPerDay` |
| `$workingDays` | `int` | Working days in the computation period |
| `$hoursPerDay` | `int` | Standard hours per day (default 8, per spec assumption) |

**Invariant**: `totalWorkingHours === workingDays × hoursPerDay`

---

### `WorkingDays\Model\Deadline`

Represents a legal deadline per CPC art. 60 (FR-010–FR-012, FR-013). Immutable DTO.

```php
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
```

**Field definitions**:

| Field | Type | Description |
|-------|------|-------------|
| `$startDate` | `CarbonImmutable` | The date from which the term is calculated |
| `$termUnit` | `TermUnit` | Unit of the deadline term (Year/Month/Week/Day) |
| `$termLength` | `int` | Positive integer length of the term |
| `$rawExpiry` | `CarbonImmutable` | Mathematically computed expiry date before working-day adjustment |
| `$resolvedExpiry` | `CarbonImmutable` | Final deadline: `rawExpiry` advanced to next working day if non-working |

**Key rule**: When `rawExpiry === resolvedExpiry`, the raw expiry was already a working day. When they differ, `resolvedExpiry` falls after `rawExpiry` — never before.

---

## Domain Services (produced by or consumed by models)

These are not models themselves but are described here for completeness of the domain picture.

### `WorkingDays\Resolver\HolidayResolver`

**Responsibility**: For a given `WorkPeriod` (and optional government days off), produce the complete ordered list of `Holiday` objects covering that period, including fixed holidays, Easter holidays, compensation days, and government-announced days.

**Key dependencies**:
- `EasterCalculator` — for Easter Sunday per year
- `CompensationDayResolver` — for the compensation shift set per year

---

### `WorkingDays\Resolver\CompensationDayResolver`

**Responsibility**: Given a year and the list of fixed holidays for that year, return the set of compensation non-working `CarbonImmutable` dates (the "shifted" working days that become non-working per art. 154 §2).

---

### `WorkingDays\Calculator\EasterCalculator`

**Responsibility**: Return the `CarbonImmutable` of Orthodox Easter Sunday for a given year, using the Meeus/Julian algorithm. Stateless; no constructor dependencies.

---

### `WorkingDays\Calculator\WorkingDaysCalculator`

**Responsibility**: Main public entry point. Composes `HolidayResolver`, `EasterCalculator`, `CompensationDayResolver`. Accepts optional government days off at construction.

**Methods** (summarised — see `contracts/public-api.md` for full signatures):
- `workingDaysInMonth(int $year, int $month): WorkingDaysResult`
- `workingDaysInYear(int $year): WorkingDaysResult`
- `workingDaysInPeriod(WorkPeriod $period): WorkingDaysResult`
- `workingHoursInPeriod(WorkPeriod $period, int $hoursPerDay = 8): WorkingHoursResult`
- `workingHoursInMonth(int $year, int $month, int $hoursPerDay = 8): WorkingHoursResult`
- `workingHoursInYear(int $year, int $hoursPerDay = 8): WorkingHoursResult`
- `holidaysInPeriod(WorkPeriod $period): array` — returns `Holiday[]`

---

### `WorkingDays\Calculator\DeadlineCalculator`

**Responsibility**: Compute CPC art. 60 deadlines. Depends on `WorkingDaysCalculator` (via `HolidayResolver`) to check whether a candidate date is a working day.

**Methods**:
- `calculate(CarbonImmutable $startDate, TermUnit $unit, int $length): Deadline`

---

## State Transitions

### Government Day Off Lifecycle

```
[external input: date]
       ↓
[WorkingDaysCalculator constructor: stores in $governmentDaysOff[]]
       ↓
[calculation call triggered]
       ↓
[HolidayResolver.resolve(period, governmentDaysOff)]
       ↓
[de-duplication: already weekend/holiday? → skip]
       ↓
[if new non-working: wrap as Holiday(type=GovernmentAnnounced)]
       ↓
[included in WorkingDaysResult.holidays / subtracted from workingDays]
```

### Deadline Resolution State Machine

```
[startDate + termUnit + termLength]
          ↓
    [compute rawExpiry]     ← CPC art. 60 arithmetic
          ↓
   [isWorkingDay(rawExpiry)?]
     /           \
   yes            no
    ↓              ↓
resolvedExpiry  advance by 1 day → loop
= rawExpiry     until working day found
```

---

## Validation Rules Summary

| Entity | Field | Rule |
|--------|-------|------|
| `WorkPeriod` | `endDate` | Must be ≥ `startDate`; throws `InvalidDateRangeException` |
| `Deadline` | `termLength` | Must be positive integer (> 0); throws `\InvalidArgumentException` |
| `WorkingDaysCalculator` | `$year` in month methods | Must be in range 2000–2100; throws `\InvalidArgumentException` |
| `WorkingDaysCalculator` | `$month` | Must be 1–12; throws `\InvalidArgumentException` |

---

## Entity Relationship Diagram

```
WorkingDaysCalculator
  ├── composes: HolidayResolver
  │     ├── uses: EasterCalculator
  │     └── uses: CompensationDayResolver
  └── produces
        ├── WorkingDaysResult
        │     └── contains: Holiday[]
        │           └── typed-by: HolidayType (enum)
        └── WorkingHoursResult

DeadlineCalculator
  ├── uses: HolidayResolver (via isWorkingDay)
  └── produces: Deadline
        └── parameterised-by: TermUnit (enum)

WorkPeriod  ——(input to)——→  WorkingDaysCalculator / HolidayResolver
```

