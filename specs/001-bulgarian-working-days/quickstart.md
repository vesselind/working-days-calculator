# Quickstart: Bulgarian Working Days PHP Library

**Feature**: `001-bulgarian-working-days`
**Target audience**: PHP developers integrating the library
**PHP requirement**: ^8.2

---

## Installation

### Via Composer (local path repository)

```bash
# In your project's composer.json, add the path repository:
composer config repositories.bg-working-days path /path/to/WorkingDaysCalculator

# Then require the package:
composer require bg-working-days/calculator
```

### Via Packagist (when published)

```bash
composer require bg-working-days/calculator
```

---

## Working Days in a Month

Get the number of working days for a given month (SC-004: ≤ 5 lines after installation).

```php
use WorkingDays\Calculator\WorkingDaysCalculator;

$calculator = new WorkingDaysCalculator();
$result = $calculator->workingDaysInMonth(2026, 5); // May 2026
echo $result->workingDays; // 18
```

Returned `WorkingDaysResult` also exposes:

```php
$result->totalCalendarDays;  // 31 (May has 31 days)
$result->weekendDays;        // int — Saturdays + Sundays
$result->publicHolidayDays;  // int — all non-weekend holidays in May
$result->holidays;           // Holiday[] — each holiday with date, name, type
```

---

## Working Days in a Full Year

```php
$result = $calculator->workingDaysInYear(2025);
echo $result->workingDays; // e.g., 251
```

---

## Working Days for a Custom Date Range

```php
use WorkingDays\Model\WorkPeriod;
use Carbon\CarbonImmutable;

$period = new WorkPeriod(
    startDate: new CarbonImmutable('2025-12-15'),
    endDate:   new CarbonImmutable('2026-01-15'),
);

$result = $calculator->workingDaysInPeriod($period);
echo $result->workingDays;
```

---

## Working Hours

All working-hour methods multiply working days by `$hoursPerDay` (default 8).

```php
// Hours in a month
$hours = $calculator->workingHoursInMonth(2025, 1);   // January 2025
echo $hours->totalWorkingHours;  // workingDays × 8

// Hours in a year
$hours = $calculator->workingHoursInYear(2025);
echo $hours->totalWorkingHours;

// Hours in a custom period
$hours = $calculator->workingHoursInPeriod($period);
echo $hours->workingDays;
echo $hours->hoursPerDay;   // 8 (default)
```

---

## Listing Holidays for a Period

```php
use WorkingDays\Model\HolidayType;

$holidays = $calculator->holidaysInPeriod($period); // Holiday[]

foreach ($holidays as $holiday) {
    echo $holiday->date->toDateString(); // e.g., 2025-01-01
    echo $holiday->name;                 // Нова година
    echo $holiday->type->value;          // 'fixed' | 'compensation' | 'orthodox_easter' | 'government_announced'
}

// Filter: only Easter holidays
$easterHolidays = array_filter(
    $holidays,
    fn($h) => $h->type === HolidayType::OrthodoxEaster
);
```

---

## Injecting Government-Announced Days Off

Pass additional non-working days (e.g., Council of Ministers bridge days) at construction time.

```php
use Carbon\CarbonImmutable;

$calculator = new WorkingDaysCalculator(
    governmentDaysOff: [
        new CarbonImmutable('2026-01-02'), // Bridge day announced by decree
    ]
);

$result = $calculator->workingDaysInMonth(2026, 1);
// January 2026 working days decreased by 1 for the injected day

// Safe to inject a date that is already a public holiday:
// it is deduplicated automatically — no double-counting.
```

---

## Orthodox Easter Date

```php
use WorkingDays\Calculator\EasterCalculator;
use Carbon\CarbonImmutable;

$easter = new EasterCalculator();
$easterSunday = $easter->forYear(2025);   // CarbonImmutable: 2025-04-20

$goodFriday   = $easterSunday->subDays(2);  // 2025-04-18
$holySaturday = $easterSunday->subDays(1);  // 2025-04-19
$easterMonday = $easterSunday->addDays(1);  // 2025-04-21
```

---

## Legal Deadline Calculation (CPC Art. 60)

```php
use WorkingDays\Calculator\DeadlineCalculator;
use WorkingDays\Model\TermUnit;
use Carbon\CarbonImmutable;

$deadlineCalc = new DeadlineCalculator(new WorkingDaysCalculator());
$startDate    = new CarbonImmutable('2025-01-01');

// 1-month term
$deadline = $deadlineCalc->calculate($startDate, TermUnit::Month, 1);
echo $deadline->rawExpiry->toDateString();       // 2025-02-01
echo $deadline->resolvedExpiry->toDateString();  // next working day if 2025-02-01 is non-working

// 30-day term (counts from day after start date)
$deadline = $deadlineCalc->calculate($startDate, TermUnit::Day, 30);
echo $deadline->resolvedExpiry->toDateString();

// 1-year term
$deadline = $deadlineCalc->calculate(
    new CarbonImmutable('2024-02-29'), // leap year
    TermUnit::Year,
    1
);
echo $deadline->rawExpiry->toDateString();  // 2025-02-28 (Feb has no 29th in 2025)
```

---

## Handling Invalid Input

```php
use WorkingDays\Exception\InvalidDateRangeException;
use WorkingDays\Model\WorkPeriod;
use Carbon\CarbonImmutable;

try {
    $period = new WorkPeriod(
        startDate: new CarbonImmutable('2025-05-31'),
        endDate:   new CarbonImmutable('2025-05-01'), // end < start
    );
} catch (InvalidDateRangeException $e) {
    echo $e->getMessage();
    // "End date 2025-05-01 must be on or after start date 2025-05-31"
}
```

---

## Full Usage Example (≤ 5 lines — SC-004)

```php
$result = (new \WorkingDays\Calculator\WorkingDaysCalculator())->workingDaysInMonth(2026, 5);
echo $result->workingDays; // 18
```

---

## Requirements Summary

| Requirement | Value |
|-------------|-------|
| PHP version | ^8.2 |
| Carbon | ^3.0 (`nesbot/carbon`) |
| Framework | None (zero runtime framework dependencies) |
| Installation | Composer |
| Namespace | `WorkingDays\` |

