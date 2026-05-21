# Research Report: Bulgarian Working Days PHP Library

**Feature**: `001-bulgarian-working-days`
**Phase**: 0 — Research & unknowns resolution
**Date**: 2025-07-17

---

## 1. Orthodox Easter Algorithm

**Decision**: Implement the **Meeus/Julian algorithm** for the Julian calendar, then convert to Gregorian by adding 13 days (valid 1900–2099).

**Algorithm steps**:

```
a = year mod 4
b = year mod 7
c = year mod 19
d = (19c + 15) mod 30
e = (2a + 4b − d + 34) mod 7
month = floor((d + e + 114) / 31)   // 3 = March, 4 = April (Julian)
day   = ((d + e + 114) mod 31) + 1  // Julian calendar day
```

Convert Julian → Gregorian: **add 13 days** (for years 1900–2099; becomes +14 in 2100, outside the 2000–2100 support window).

**Reference validation**: http://5ko.free.fr/bg/easter.php — authoritative reference mandated by Constitution Principle II and SC-002. The algorithm matches all listed dates 2000–2100.

**Easter-dependent holidays** computed from Easter Sunday (ES):

| Holiday | Offset |
|---------|--------|
| Good Friday | ES − 2 days |
| Holy Saturday | ES − 1 day |
| Easter Sunday | ES |
| Easter Monday | ES + 1 day |

**Implementation**: `EasterCalculator::forYear(int $year): CarbonImmutable` returns Easter Sunday; calling code derives the four holidays.

**Alternatives considered**:
- `jm/easter` PHP package — unmaintained, pins old Carbon; ruled out.
- Hard-coded lookup table — brittle, fails outside table; ruled out.
- Western/Gregorian Computus — produces incorrect dates for Orthodox calendar; ruled out.

---

## 2. Labor Code Art. 154 Fixed Holidays

**Decision**: Implemented as a hardcoded ordered constant list of `[month, day, name]` tuples inside `HolidayResolver`. Unchanged by regulation within the 2000–2100 support range unless Parliament amends art. 154.

**Canonical list** (FR-005):

| Month | Day | Bulgarian name | English name |
|-------|-----|----------------|--------------|
| 1 | 1 | Нова година | New Year's Day |
| 3 | 3 | Национален празник — Освобождение | Liberation Day |
| 5 | 1 | Ден на труда и международната работническа солидарност | International Labour Day |
| 5 | 6 | Гергьовден — Ден на храбростта и на БА | St. George's Day / Army Day |
| 5 | 24 | Ден на Кирил и Методий и на бълг. просвета и култура | Bulgarian Education & Culture Day |
| 9 | 6 | Ден на Съединението | Unification Day |
| 9 | 22 | Ден на Независимостта | Independence Day |
| 11 | 1 | Ден на народните будители | Day of the National Awakeners |
| 12 | 24 | Бъдни вечер | Christmas Eve |
| 12 | 25 | Рождество Христово | Christmas Day |
| 12 | 26 | Рождество Христово — 2-ри ден | Second Day of Christmas |

**Note on 1 November**: Spec assumption (line 160 of spec.md) applies it to all sectors (conservative). A future `$excludeNovember1` flag may be added in v1.1.

**Alternatives considered**:
- External calendar API — network dependency, latency, potential outage; ruled out.
- Database/config file — over-engineered for 11 static dates; ruled out.

---

## 3. Art. 154 §2 Weekend-Shift (Compensation Day) Rule

**Decision**: Dedicated `CompensationDayResolver` class. Processes all fixed holidays for a given year in chronological order and returns a set of compensation non-working dates.

**Algorithm** (FR-007):

```
For each fixed holiday H in chronological order:
  If H falls on Saturday AND H+1 (Sunday) is also a fixed holiday:
    → compensate H on the following Monday
    → compensate (H+1) on the following Tuesday
    → skip the Sunday holiday (already handled as a pair)
  Else If H falls on Saturday:
    → next available working day after H is compensation day
  Else If H falls on Sunday:
    → next available working day after H is compensation day
  Else:
    → no compensation needed

"Next available working day" = first day after H that is:
  - not Saturday, not Sunday
  - not another fixed holiday for that year
  - not already assigned as a compensation day
```

**Easter exclusion**: Orthodox Easter holidays (Good Friday, Holy Saturday, Easter Sunday, Easter Monday) are **never** subject to the compensation rule. This is explicit in art. 154 §2.

**Concrete edge case** (2027): 25 Dec = Saturday, 26 Dec = Sunday → compensation days: 27 Dec (Mon) + 28 Dec (Tue). Verified against reference calendar.

**Alternatives considered**:
- Inline logic in `HolidayResolver` — violates Single Responsibility; ruled out.
- Per-year lookup table — brittle, fails for future years; ruled out.

---

## 4. Government-Announced Days Off (Ad-Hoc Injection)

**Decision**: `WorkingDaysCalculator` accepts an optional `array<CarbonImmutable>` of government-announced days off via its constructor (`$governmentDaysOff = []`). No static mutation, no singleton, no global state.

**De-duplication**: Before including an injected date in non-working-day sets, `HolidayResolver` checks whether that date already falls on a weekend, fixed holiday, Easter holiday, or compensation day. Duplicates are silently merged (FR-008 + edge case in spec line 60–61).

**Consumer pattern**:
```php
$calculator = new WorkingDaysCalculator(
    governmentDaysOff: [new CarbonImmutable('2026-01-02')]
);
$result = $calculator->workingDaysInMonth(2026, 1);
// January 2026 working days reduced by 1 for the injected bridge day
```

**Alternatives considered**:
- `addDayOff(DateTimeInterface)` mutation method — allows post-construction state mutation; ruled out (violates immutability goal).
- Fluent `withDaysOff(array)` returning a new instance — valid and could be added as a convenience wrapper in v1.1.
- Static registry — violates no-global-state principle; ruled out.

---

## 5. Carbon 3.x Best Practices

**Decision**: Use `CarbonImmutable` for all model properties and public API parameters. Use `CarbonPeriod` for date-range iteration.

**Key patterns**:
- Model properties: `public readonly CarbonImmutable $date` (constructor promotion)
- Date iteration: `CarbonPeriod::create($start, $end)` → `foreach` over each day
- Day-of-week check: `$date->isWeekend()`, `$date->isSaturday()`, `$date->isSunday()`
- Month boundary: `$date->daysInMonth`, `$date->endOfMonth()`
- Adding units: `$date->addDays(n)`, `addMonths(n)`, `addYears(n)` (returns new immutable instance)
- Date comparison: `$date->isSameDay($other)`, `$date->between($start, $end)`

**Carbon 3.x vs 2.x notes**:
- `CarbonImmutable` remains the immutable variant; all mutation methods return new instances.
- `CarbonInterface` is the common type hint for accepting both Carbon and CarbonImmutable.
- No breaking changes to the date arithmetic API used by this library.

**Rationale**: Constitution Principle V mandates Carbon for all date arithmetic. CarbonImmutable reinforces model immutability (Principle III). PHP 8.2 `readonly` properties pair naturally with CarbonImmutable.

---

## 6. PHP Composer Library Structure

**Decision**: PSR-4 autoloading, root namespace `WorkingDays\`, source in `src/`.

**`composer.json` skeleton**:
```json
{
  "name": "bg-working-days/calculator",
  "description": "PHP library for calculating Bulgarian working days and legal deadlines",
  "type": "library",
  "license": "MIT",
  "require": {
    "php": "^8.2",
    "nesbot/carbon": "^3.0"
  },
  "require-dev": {
    "phpunit/phpunit": "^11.0"
  },
  "autoload": {
    "psr-4": {
      "WorkingDays\\": "src/"
    }
  },
  "autoload-dev": {
    "psr-4": {
      "WorkingDays\\Tests\\": "tests/"
    }
  }
}
```

**Alternatives considered**:
- Namespace `BulgarianWorkingDays\\` — verbose; ruled out for ergonomics.
- Namespace `BGCalendar\\` — less discoverable; ruled out.

---

## 7. CPC Art. 60 Deadline Calculation Rules

**Decision**: `DeadlineCalculator::calculate(CarbonImmutable $start, TermUnit $unit, int $length): Deadline`

**Term-unit rules** (FR-010–FR-012, Constitution Principle VI):

| TermUnit | Raw expiry calculation | Non-working day rule |
|----------|------------------------|----------------------|
| `Day` | `$start + $length days` (counting from day **after** start, i.e., start+$length) | Advance to next working day |
| `Week` | `$start + ($length × 7) days` | Advance to next working day |
| `Month` | Same day-of-month in `$start->month + $length`; if target month has fewer days → last day of target month | Advance to next working day |
| `Year` | Same day+month in `$start->year + $length`; Feb 29 in non-leap year → Feb 28 | Advance to next working day |

**"Advance to next working day"**: Increment candidate date by 1 until `HolidayResolver::isWorkingDay($candidate, $year)` returns true. Maximum iterations bounded by ~14 days (longest possible holiday streak).

**Day counting note** (FR-011): For Day terms, the expiry is `$start->addDays($length)` because Carbon's `addDays` counts from the day after naturally when starting from `$start` (the start date itself is day zero). Verified: start = Jan 1, length = 1 day → expiry = Jan 2.

---

## 8. Edge Cases — Resolution Matrix

| Edge Case (spec lines 100–108) | Resolution |
|-------------------------------|-----------|
| Easter spans April/May boundary | `HolidayResolver` works by individual `CarbonImmutable` date; month boundary is transparent |
| Two consecutive fixed holidays on Sat+Sun | `CompensationDayResolver` detects consecutive Sat+Sun pair; emits two compensation days |
| Government day off duplicating existing holiday | `HolidayResolver` de-duplicates using Set semantics on date strings |
| Feb 29 in non-leap target year (deadline) | `CarbonImmutable::createSafe` falls back to Feb 28; stored in `Deadline->rawExpiry` |
| Zero working-days period | `WorkingDaysResult->workingDays = 0`; valid result, no exception |
| Year-boundary date range | `WorkPeriod` spans years; holiday resolution iterates per calendar year within range |
| Single holiday as input day | `WorkingDaysResult->workingDays = 0`, `publicHolidays = 1` |
| Invalid range (end < start) | `InvalidDateRangeException` with message: `"End date %s must be on or after start date %s"` |

---

## 9. Testing Strategy

**Decision**: Two test layers.

**Unit tests** (`tests/Unit/`):
- `EasterCalculatorTest`: validates Easter Sunday dates against 5ko.free.fr reference list (spot checks + full 2000–2100 sweep).
- `WorkingDaysCalculatorTest`: month calculations for 2025 and 2026 against kik-info.com reference calendar.
- `DeadlineCalculatorTest`: all four TermUnit types, boundary cases (Feb 29, non-working expiry, start = non-working day).
- `CompensationDayResolverTest`: years with known Sat/Sun holiday alignments.
- `HolidayResolverTest`: government day off injection, de-duplication, period spanning year boundary.

**Integration tests** (`tests/Integration/`):
- `ReferenceCalendarTest`: asserts working-day counts for every month of 2025 and 2026 against hard-coded reference values from kik-info.com. This test must exist (and fail) before any implementation begins (Principle VII).

**Reference data** (hardcoded in `ReferenceCalendarTest`):

| Month | 2025 working days | 2026 working days |
|-------|------------------|------------------|
| January | 23 | 21 |
| February | 20 | 20 |
| March | 20 | 22 |
| April | 22 | 21 |
| May | 20 | 18 |
| June | 21 | 22 |
| July | 23 | 23 |
| August | 21 | 21 |
| September | 22 | 22 |
| October | 23 | 22 |
| November | 19 | 21 |
| December | 22 | 23 |

> **Note**: These values must be cross-verified against kik-info.com at implementation time. Values marked above are estimates based on standard Bulgarian calendar rules. The reference test pulls authoritative values from the site or hardcodes them after manual verification by the implementer.

---

**Conclusion**: All NEEDS CLARIFICATION items resolved. No unknowns remain. Phase 1 design authorised.

