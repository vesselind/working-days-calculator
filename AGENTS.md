# AGENTS.md — Project Context for AI Agents

## Project

**Bulgarian Working Days Calculator** — a standalone, framework-agnostic PHP library for calculating Bulgarian working days, working hours, public holidays (Labor Code art. 154), and legal deadlines (CPC art. 60).

- **GitHub**: `https://github.com/vesselind/working-days-calculator`
- **Packagist**: `vesselind/working-days-calculator`
- **Root namespace**: `Vesselind\WorkingDaysCalculator\`

---

## Technology Stack

| Layer | Choice |
|---|---|
| Language | PHP ^8.2 (`declare(strict_types=1)` in every file) |
| Date arithmetic | `nesbot/carbon` ^3.0 (`CarbonImmutable`) |
| Testing | PHPUnit ^11.0 |
| Autoloading | PSR-4 via Composer |
| Framework | None — zero runtime framework dependencies |

---

## Project Structure

```
src/
├── Calculator/
│   ├── EasterCalculator.php          # Meeus/Julian Orthodox Easter (2000–2100)
│   ├── WorkingDaysCalculator.php     # Main public entry point
│   └── DeadlineCalculator.php        # CPC art. 60 deadline calculation
├── Model/
│   ├── Holiday.php                   # readonly DTO: date, name, type
│   ├── HolidayType.php               # BackedEnum: Fixed|Compensation|OrthodoxEaster|GovernmentAnnounced
│   ├── WorkPeriod.php                # readonly DTO: startDate, endDate (validates end >= start)
│   ├── WorkingDaysResult.php         # readonly DTO: totalCalendarDays, workingDays, weekendDays, publicHolidayDays, Holiday[]
│   ├── WorkingHoursResult.php        # readonly DTO: totalWorkingHours, workingDays, hoursPerDay
│   ├── Deadline.php                  # readonly DTO: startDate, termUnit, termLength, rawExpiry, resolvedExpiry
│   └── TermUnit.php                  # BackedEnum: Year|Month|Week|Day
├── Resolver/
│   ├── HolidayResolver.php           # Resolves all non-working days (fixed + Easter + compensation + govt)
│   └── CompensationDayResolver.php   # art. 154 §2 weekend-shift computation
└── Exception/
    └── InvalidDateRangeException.php

tests/
├── Unit/
│   ├── Calculator/
│   │   ├── EasterCalculatorTest.php
│   │   ├── WorkingDaysCalculatorTest.php
│   │   └── DeadlineCalculatorTest.php
│   ├── Resolver/
│   │   ├── HolidayResolverTest.php
│   │   └── CompensationDayResolverTest.php
│   └── EdgeCaseTest.php
└── Integration/
    └── ReferenceCalendarTest.php     # Cross-checks 2025/2026 against kik-info.com reference data

composer.json
phpunit.xml
README.md
specs/001-bulgarian-working-days/    # Feature spec, plan, data-model, tasks, contracts
```

---

## Shell Commands

```powershell
# Install dependencies
composer install

# Run full test suite
.\vendor\bin\phpunit

# Run a single test file
.\vendor\bin\phpunit tests/Unit/Calculator/EasterCalculatorTest.php

# Regenerate autoloader (after namespace changes)
composer dump-autoload
```

---

## Key Design Rules

1. **No associative arrays** in any public API — use typed `readonly` value objects.
2. **No global state, no static mutation** — government day injection via constructor only.
3. **No framework runtime dependencies** — Carbon is the only runtime dependency.
4. **All model classes** use PHP 8.2 `readonly` properties and constructor promotion.
5. **Calendar support range**: 2000–2100 (Easter algorithm limitation).
6. **Test-first** — `ReferenceCalendarTest` must exist and fail before implementation.

---

## Spec Artifacts

| File | Purpose |
|---|---|
| `specs/001-bulgarian-working-days/spec.md` | Feature requirements |
| `specs/001-bulgarian-working-days/plan.md` | Implementation plan & architecture |
| `specs/001-bulgarian-working-days/data-model.md` | Data model & class design |
| `specs/001-bulgarian-working-days/tasks.md` | Task list (T001–T038, all completed) |
| `specs/001-bulgarian-working-days/contracts/public-api.md` | Public API contract |
| `specs/001-bulgarian-working-days/research.md` | Reference calendar data |
