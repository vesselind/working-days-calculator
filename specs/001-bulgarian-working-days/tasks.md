---
description: "Task list for Bulgarian Working Days PHP Library"
---

# Tasks: Bulgarian Working Days PHP Library

**Input**: Design documents from `specs/001-bulgarian-working-days/`

**Prerequisites**: plan.md ✅ spec.md ✅ research.md ✅ data-model.md ✅ contracts/public-api.md ✅ quickstart.md ✅

**Tests**: Tests are **MANDATORY** for this feature. Constitution Principle VII (plan.md) is NON-NEGOTIABLE:
`ReferenceCalendarTest.php` MUST be created and confirmed failing before any implementation begins.
All unit tests must be written BEFORE their corresponding implementations.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story?] Description`

- **[P]**: Can run in parallel (different files, no dependencies between them)
- **[Story]**: Which user story this task belongs to (US1–US5 map to spec.md priority order)
- All file paths are relative to repository root

## Path Conventions

Single-project layout (per plan.md):

```
src/Calculator/   src/Model/   src/Resolver/   src/Exception/
tests/Unit/Calculator/   tests/Unit/Resolver/   tests/Integration/
```

---

## Phase 1: Setup (Project Initialization)

**Purpose**: Bootstrap the Composer library skeleton. No user story work can begin until Phase 1 is complete.

- [ ] T001 Create directory structure: `src/Calculator/`, `src/Model/`, `src/Resolver/`, `src/Exception/`, `tests/Unit/Calculator/`, `tests/Unit/Resolver/`, `tests/Integration/` at repository root
- [ ] T002 Create `composer.json` with name `bg-working-days/calculator`, type `library`, license `MIT`, `require` PHP ^8.2 + `nesbot/carbon` ^3.0, `require-dev` `phpunit/phpunit` ^11.0, PSR-4 autoloads `WorkingDays\`→`src/` and `WorkingDays\Tests\`→`tests/` (research.md §6 skeleton)
- [ ] T003 [P] Create `phpunit.xml` configuring two test-suites (`Unit` → `tests/Unit`, `Integration` → `tests/Integration`), bootstrap `vendor/autoload.php`, colors enabled
- [ ] T004 [P] Create `README.md` skeleton with library title, one-line description, and `composer require bg-working-days/calculator` placeholder

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Shared models, enums, exception, and core resolvers that ALL user stories depend on. No user story phase can begin until this phase is complete.

**⚠️ CRITICAL — Test FIRST**: T005 must be run and confirmed FAILING before any other Phase 2 task is committed (Constitution Principle VII, plan.md line 57).

### Integration Harness (must exist and FAIL first)

- [ ] T005 Create `tests/Integration/ReferenceCalendarTest.php` — assert `workingDaysInMonth()` for every month of 2025 and 2026 against the hardcoded reference values from research.md §9 (Jan–Dec 2025: 23,20,20,22,20,21,23,21,22,23,19,22 / Jan–Dec 2026: 21,20,22,21,18,22,23,21,22,22,21,23); run `vendor/bin/phpunit` and confirm all assertions FAIL before proceeding

### Shared Models & Enums (parallelizable once T005 is confirmed failing)

- [ ] T006 [P] Create `src/Model/HolidayType.php` — `enum HolidayType: string` BackedEnum with cases `Fixed='fixed'`, `Compensation='compensation'`, `OrthodoxEaster='orthodox_easter'`, `GovernmentAnnounced='government_announced'` (data-model.md §Enumerations; FR-014)
- [ ] T007 [P] Create `src/Model/TermUnit.php` — `enum TermUnit: string` BackedEnum with cases `Year='year'`, `Month='month'`, `Week='week'`, `Day='day'` (data-model.md §Enumerations; FR-014)
- [ ] T008 [P] Create `src/Exception/InvalidDateRangeException.php` — `final class InvalidDateRangeException extends \InvalidArgumentException {}`; message format: `"End date %s must be on or after start date %s"` (contracts/public-api.md §Exceptions)
- [ ] T009 [P] Create `src/Model/Holiday.php` — `final class Holiday` with constructor-promoted `readonly CarbonImmutable $date`, `readonly string $name`, `readonly HolidayType $type`; `declare(strict_types=1)` (data-model.md §Holiday)
- [ ] T010 [P] Create `src/Model/WorkPeriod.php` — `final class WorkPeriod` with `readonly CarbonImmutable $startDate, $endDate`; constructor validates `$endDate >= $startDate`, throws `InvalidDateRangeException` on violation; implement `static forMonth(int $year, int $month): self` and `static forYear(int $year): self` factory methods using Carbon's `startOfMonth`/`endOfMonth`/`startOfYear`/`endOfYear` (data-model.md §WorkPeriod; contracts/public-api.md §WorkPeriod)

### Core Algorithms

- [ ] T011 Implement `src/Calculator/EasterCalculator.php` — `final class EasterCalculator`; `forYear(int $year): CarbonImmutable` using the Meeus/Julian algorithm (research.md §1: `a=year%4, b=year%7, c=year%19, d=(19c+15)%30, e=(2a+4b−d+34)%7, month=floor((d+e+114)/31), day=(d+e+114)%31+1`) then add 13 days for Julian→Gregorian conversion; throw `\InvalidArgumentException` for`$year < 2000 || $year > 2100`
- [ ] T012 [P] Implement `src/Resolver/CompensationDayResolver.php` — `final class CompensationDayResolver`; `resolveForYear(int $year, array $fixedHolidays): array` returns `CarbonImmutable[]`; process fixed holidays in chronological order: if Sat AND next day (Sun) is also a fixed holiday → emit Mon+Tue as compensation days (skip the Sun holiday as handled in pair); if Sat alone → next available working day (not already a fixed holiday or assigned compensation day); if Sun alone → next available working day; Easter holidays are NEVER passed into this method (research.md §3 algorithm)
- [ ] T013 Implement `src/Resolver/HolidayResolver.php` — `final class HolidayResolver`; constructor takes `EasterCalculator` and `CompensationDayResolver`; `resolve(WorkPeriod $period, array $governmentDaysOff = []): array` returns `Holiday[]` in chronological order; produce all holidays for each calendar year spanned by the period: 11 fixed holidays per research.md §2 (name in Bulgarian), 4 Easter holidays (ES−2 GoodFriday, ES−1 HolySaturday, ES Easter Sunday, ES+1 EasterMonday), compensation days via `CompensationDayResolver`; filter to dates within the `WorkPeriod`; government-announced days handled in Phase 5 (US3)

**Checkpoint**: Foundation ready — user stories may now be implemented.

---

## Phase 3: User Story 1 — Calculate Working Days in a Month (Priority: P1) 🎯 MVP

**Goal**: Deliver `workingDaysInMonth()`, `workingDaysInYear()`, `workingDaysInPeriod()`, and `holidaysInPeriod()` backed by correct Bulgarian public holiday logic.

**Independent Test**: Call `$calculator->workingDaysInMonth(2026, 5)` and assert result `->workingDays === 18`; run `ReferenceCalendarTest` for full 2025/2026 validation.

### Tests for User Story 1 — Write FIRST, confirm FAIL before T018

> **NOTE: These tests MUST exist and FAIL before the corresponding implementation tasks (T018–T019) are written.**

- [ ] T014 [P] [US1] Create `tests/Unit/Calculator/EasterCalculatorTest.php` — assert `forYear(2025)` returns `2025-04-20`; `forYear(2026)` returns `2026-04-05`; `forYear(2000)` returns `2000-04-30`; `forYear(2100)` returns `2100-04-05`; assert `\InvalidArgumentException` thrown for year 1999 and year 2101 (spec US4 acceptance scenario 1; SC-002)
- [ ] T015 [P] [US1] Create `tests/Unit/Resolver/CompensationDayResolverTest.php` — test 2027 (25 Dec=Sat, 26 Dec=Sun → compensation Mon 27 Dec + Tue 28 Dec); test a year with a single Sat holiday → one compensation day on following Mon; test a year with no weekend-falling fixed holidays → empty result; assert Easter holidays are never included as input to the resolver
- [ ] T016 [P] [US1] Create `tests/Unit/Resolver/HolidayResolverTest.php` — for year 2025, assert all 11 fixed holidays are present with correct Bulgarian names and `HolidayType::Fixed`; assert 4 Easter holidays are present with `HolidayType::OrthodoxEaster`; assert compensation days have `HolidayType::Compensation`; test a `WorkPeriod` spanning Dec 28–Jan 3 (year boundary) returns holidays from both years; test `holidaysInPeriod` returns items in chronological order
- [ ] T017 [P] [US1] Create `tests/Unit/Calculator/WorkingDaysCalculatorTest.php` — assert `workingDaysInMonth(2025, 1)->workingDays === 23`; assert `workingDaysInMonth(2026, 5)->workingDays === 18`; assert `totalCalendarDays + weekendDays + publicHolidayDays` invariant holds; assert `workingDaysInYear(2025)` returns correct annual total; assert `workingDaysInPeriod` for a custom range returns correct count; assert `holidaysInPeriod` returns `Holiday[]` (not arrays); assert `\InvalidArgumentException` for year 1999, year 2101, month 0, month 13

### Implementation for User Story 1

- [ ] T018 [P] [US1] Create `src/Model/WorkingDaysResult.php` — `final class WorkingDaysResult` with constructor-promoted `readonly int $totalCalendarDays`, `$workingDays`, `$weekendDays`, `$publicHolidayDays`, `readonly array $holidays` (`Holiday[]`); add `@var Holiday[]` docblock; `declare(strict_types=1)` (data-model.md §WorkingDaysResult; contracts/public-api.md §WorkingDaysResult)
- [ ] T019 [US1] Implement `src/Calculator/WorkingDaysCalculator.php` — `final class WorkingDaysCalculator`; constructor `(array $governmentDaysOff = [])` stores the list (injection used in US3); implement `workingDaysInMonth(int $year, int $month): WorkingDaysResult` (create `WorkPeriod::forMonth`, call `workingDaysInPeriod`); `workingDaysInYear(int $year): WorkingDaysResult` (use `WorkPeriod::forYear`); `workingDaysInPeriod(WorkPeriod $period): WorkingDaysResult` — iterate period with `CarbonPeriod`, tally `$weekendDays` via `isWeekend()`, resolve holidays via `HolidayResolver::resolve()`, compute `$workingDays = $totalCalendarDays − $weekendDays − $publicHolidayDays`; `holidaysInPeriod(WorkPeriod $period): array`; validate `$year` in 2000–2100 and `$month` in 1–12 with `\InvalidArgumentException` (contracts/public-api.md §WorkingDaysCalculator; data-model.md §WorkingDaysCalculator)
- [ ] T020 [US1] Run `vendor/bin/phpunit tests/Integration/ReferenceCalendarTest.php` and verify it passes — all 24 monthly working-day assertions for 2025 and 2026 must be GREEN (SC-001 gate; plan.md Constitution Principle VII)

**Checkpoint**: US1 independently functional. `$calculator->workingDaysInMonth(2026, 5)->workingDays === 18` ✅

---

## Phase 4: User Story 2 — Calculate Working Hours for Flexible Periods (Priority: P2)

**Goal**: Add `workingHoursInMonth()`, `workingHoursInYear()`, and `workingHoursInPeriod()` that multiply working days by a configurable `$hoursPerDay`.

**Independent Test**: Call `workingHoursInYear(2025)`, assert `->totalWorkingHours === workingDaysInYear(2025)->workingDays * 8`.

### Tests for User Story 2 — Write FIRST, confirm FAIL before T022

> **NOTE: Add these cases to the existing WorkingDaysCalculatorTest.php; ensure they FAIL before T022–T023 are implemented.**

- [ ] T021 [US2] Extend `tests/Unit/Calculator/WorkingDaysCalculatorTest.php` with working-hours cases: `workingHoursInMonth(2025, 1)` → `totalWorkingHours === 184` (23 days × 8); `workingHoursInYear(2025)` → `totalWorkingHours === sum-of-monthly-working-days × 8`; `workingHoursInPeriod` over a custom range returns `workingDays * hoursPerDay`; custom `$hoursPerDay = 6` is reflected in result; `\InvalidArgumentException` thrown for `$hoursPerDay < 1` (spec US2 acceptance scenarios; SC-004)

### Implementation for User Story 2

- [ ] T022 [P] [US2] Create `src/Model/WorkingHoursResult.php` — `final class WorkingHoursResult` with constructor-promoted `readonly int $totalWorkingHours`, `$workingDays`, `$hoursPerDay`; `declare(strict_types=1)` (data-model.md §WorkingHoursResult; contracts/public-api.md §WorkingHoursResult)
- [ ] T023 [US2] Add `workingHoursInMonth(int $year, int $month, int $hoursPerDay = 8): WorkingHoursResult`, `workingHoursInYear(int $year, int $hoursPerDay = 8): WorkingHoursResult`, and `workingHoursInPeriod(WorkPeriod $period, int $hoursPerDay = 8): WorkingHoursResult` to `src/Calculator/WorkingDaysCalculator.php` — each delegates to the corresponding `workingDaysIn*()` method and multiplies `->workingDays * $hoursPerDay`; validate `$hoursPerDay >= 1` with `\InvalidArgumentException` (contracts/public-api.md §WorkingDaysCalculator)

**Checkpoint**: US1 and US2 independently functional.

---

## Phase 5: User Story 3 — Inject Government-Announced Additional Days Off (Priority: P3)

**Goal**: Make the `$governmentDaysOff` constructor array actually affect calculations — injected dates reduce working-day counts with correct de-duplication.

**Independent Test**: Construct `new WorkingDaysCalculator(governmentDaysOff: [new CarbonImmutable('2026-01-02')])`, call `workingDaysInMonth(2026, 1)`, assert `->workingDays === 20` (21 − 1).

### Tests for User Story 3 — Write FIRST, confirm FAIL before T026

> **NOTE: These tests MUST fail before T026–T027 are implemented.**

- [ ] T024 [US3] Extend `tests/Unit/Resolver/HolidayResolverTest.php` with government injection scenarios: injecting a normally-working weekday reduces `workingDays` count by 1; injecting a date already a public holiday produces no double-deduction (`publicHolidayDays` unchanged); injecting a Saturday produces no change to `workingDays` (it is already a weekend); injecting three different working dates reduces count by exactly 3; injected day appears in `->holidays` as `HolidayType::GovernmentAnnounced` (spec US3 acceptance scenarios; FR-008)
- [ ] T025 [US3] Add government-day integration scenario to `tests/Integration/ReferenceCalendarTest.php`: construct `WorkingDaysCalculator(governmentDaysOff: [new CarbonImmutable('2026-01-02')])`, assert `workingDaysInMonth(2026, 1)->workingDays === 20`; assert `workingDaysInMonth(2026, 1)->holidays` contains an entry with `type === HolidayType::GovernmentAnnounced` for `2026-01-02` (SC-005)

### Implementation for User Story 3

- [ ] T026 [US3] Implement government day de-duplication in `src/Resolver/HolidayResolver.php` — in `resolve()`, after building the full set of non-working dates (fixed + Easter + compensation), iterate `$governmentDaysOff`; for each date, check if it already exists in the non-working set using `isSameDay()` comparison; if not already non-working, wrap as `new Holiday($date, 'Неработен ден (правителствено решение)', HolidayType::GovernmentAnnounced)` and add to the result; if already non-working, skip silently; use Set semantics (indexed by `toDateString()`) to prevent duplicate entries (research.md §4; FR-008; spec US3 edge case)
- [ ] T027 [US3] Verify `src/Calculator/WorkingDaysCalculator.php` passes `$this->governmentDaysOff` to every `HolidayResolver::resolve()` call — inspect `workingDaysInPeriod`, `workingDaysInMonth`, `workingDaysInYear`, `holidaysInPeriod`, and all `workingHoursIn*()` delegate calls; no logic change required if T019/T023 already thread the param through; confirm with the Phase 5 test suite

**Checkpoint**: US1, US2, and US3 independently functional.

---

## Phase 6: User Story 4 — Calculate Orthodox Easter Dates (Priority: P4)

**Goal**: Guarantee `EasterCalculator::forYear()` is publicly accessible, fully verified against the 5ko.free.fr reference list, and that all four Easter-dependent holidays are correctly resolved for every year.

**Independent Test**: Run `EasterCalculatorTest` sweep over spot-check years covering 2000–2100; all assertions pass against the 5ko.free.fr reference (SC-002).

### Tests for User Story 4 — Write FIRST, confirm FAIL for any new assertions

> **NOTE: Expand the existing EasterCalculatorTest.php and HolidayResolverTest.php; new assertions must FAIL before T030 is applied.**

- [ ] T028 [US4] Expand `tests/Unit/Calculator/EasterCalculatorTest.php` with a full-sweep dataset — add at least 20 verified anchor dates across 2000–2100 from http://5ko.free.fr/bg/easter.php (e.g., 2000-04-30, 2010-04-04, 2020-04-19, 2027-05-02, 2050-04-12, 2099-04-08); assert each returns the exact expected `CarbonImmutable` date (SC-002)
- [ ] T029 [P] [US4] Add Easter boundary scenarios to `tests/Unit/Resolver/HolidayResolverTest.php` — for a year where Easter falls in April (e.g., 2025: ES=Apr 20), assert Good Friday (Apr 18), Holy Saturday (Apr 19), Easter Sunday (Apr 20), Easter Monday (Apr 21) all appear in `resolve()` output with `HolidayType::OrthodoxEaster`; for a year where Easter spans April/May (e.g., 2027: ES=May 2), assert Holy Saturday (Apr 30) is returned when querying April, and Easter Sunday (May 2), Easter Monday (May 3) are returned when querying May (spec US4 acceptance scenarios 2 & 3; spec edge case line 101)

### Implementation for User Story 4

- [ ] T030 [US4] Audit `src/Calculator/EasterCalculator.php` against the extended test data — if any Meeus/Julian computation is off, fix the integer arithmetic (ensure integer division, not float); confirm `src/Resolver/HolidayResolver.php` correctly offsets ES−2 (Good Friday), ES−1 (Holy Saturday), ES+1 (Easter Monday) using `CarbonImmutable::subDays()` / `addDays()`; no architecture change expected if Phase 2 implementation was correct

**Checkpoint**: US1–US4 independently functional. `EasterCalculatorTest` sweep passes (SC-002) ✅

---

## Phase 7: User Story 5 — Calculate Legal Deadlines per CPC Art. 60 (Priority: P5)

**Goal**: Deliver `DeadlineCalculator::calculate()` implementing all four `TermUnit` types with correct CPC art. 60 arithmetic and automatic advancement past non-working days.

**Independent Test**: `$calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Month, 1)` → `rawExpiry = 2025-02-01`; if Feb 1 is non-working, `resolvedExpiry` advances to next working day; all four TermUnit types pass.

### Tests for User Story 5 — Write FIRST, confirm FAIL before T032

> **NOTE: These tests MUST exist and FAIL before the Deadline model and DeadlineCalculator are implemented.**

- [ ] T031 [US5] Create `tests/Unit/Calculator/DeadlineCalculatorTest.php` — Day: start=2025-01-01 + 1 day → rawExpiry=2025-01-02 (FR-011); Day: start=2025-01-01 + 30 days → rawExpiry=2025-01-31; Week: start=2025-01-01 + 2 weeks → rawExpiry=2025-01-15; Month: start=2025-01-31 + 1 month → rawExpiry=2025-02-28 (shorter month, FR-012); Year: start=2024-02-29 + 1 year → rawExpiry=2025-02-28 (no Feb 29 in 2025, FR-012); expiry on Sunday → resolvedExpiry=next Monday (if not also non-working); expiry on Bulgarian public holiday → resolvedExpiry advances past it; expiry within a holiday cluster → resolvedExpiry is the first working day after the cluster; `\InvalidArgumentException` for termLength=0; `\InvalidArgumentException` for termLength < 1 (spec US5 acceptance scenarios 1–5; SC-003)

### Implementation for User Story 5

- [ ] T032 [P] [US5] Create `src/Model/Deadline.php` — `final class Deadline` with constructor-promoted `readonly CarbonImmutable $startDate`, `readonly TermUnit $termUnit`, `readonly int $termLength`, `readonly CarbonImmutable $rawExpiry`, `readonly CarbonImmutable $resolvedExpiry`; `declare(strict_types=1)` (data-model.md §Deadline; contracts/public-api.md §Deadline)
- [ ] T033 [US5] Implement `src/Calculator/DeadlineCalculator.php` — `final class DeadlineCalculator`; constructor `(WorkingDaysCalculator $calculator)`; implement `calculate(CarbonImmutable $startDate, TermUnit $unit, int $length): Deadline`: validate `$length >= 1` (throw `\InvalidArgumentException`); compute `$rawExpiry` per research.md §7 TermUnit table (`Day`→`$startDate->addDays($length)`, `Week`→`$startDate->addDays($length * 7)`, `Month`→`$startDate->addMonthsNoOverflow($length)`, `Year`→`$startDate->addYearsNoOverflow($length)`); advance `$resolvedExpiry` forward day-by-day from `$rawExpiry` using `HolidayResolver` (via `WorkingDaysCalculator`) until a working day is reached (max ~14 iterations per research.md §7); construct and return `Deadline` DTO (contracts/public-api.md §DeadlineCalculator)

**Checkpoint**: All five user stories independently functional. Full test suite should be GREEN.

---

## Phase 8: Polish & Cross-Cutting Concerns

**Purpose**: Documentation, hardening, quickstart validation, final suite confirmation.

- [ ] T034 [P] Write complete `README.md` — installation via Composer (path repo + Packagist), all six usage examples from `specs/001-bulgarian-working-days/quickstart.md` (working days in month/year/range, working hours, government days off injection, Easter, deadline), requirements table (PHP ^8.2, Carbon ^3.0), MIT license badge (SC-004 — "≤5 lines after installation" example must appear verbatim)
- [ ] T035 [P] Add edge-case and validation tests to `tests/Unit/` — `WorkPeriod` with `endDate < startDate` → `InvalidDateRangeException` with exact message format; `workingDaysInMonth` year=1999 → `\InvalidArgumentException`; `workingDaysInMonth` month=13 → `\InvalidArgumentException`; `workingHoursInMonth` with `$hoursPerDay=0` → `\InvalidArgumentException`; `workingDaysInPeriod` for a period containing only weekends → `workingDays === 0`; `workingDaysInPeriod` for a single holiday date → `workingDays === 0`, `publicHolidayDays === 1` (spec edge cases, data-model.md §Validation Rules)
- [ ] T036 [P] Run the complete `quickstart.md` end-to-end validation — manually execute every code block in `specs/001-bulgarian-working-days/quickstart.md` against the installed library: confirm `workingDaysInMonth(2026, 5)->workingDays === 18`, `forYear(2025)` returns `2025-04-20`, deadline start=2025-01-01 + 1 month → rawExpiry=2025-02-01; document any deviations
- [ ] T037 Run full PHPUnit test suite `vendor/bin/phpunit` (all Unit + Integration suites) and confirm zero failures — must satisfy SC-006 ("passes its full automated test suite with zero failures against all reference calendar data")
- [ ] T038 [P] Add PHPDoc blocks to all public methods in `src/Calculator/WorkingDaysCalculator.php`, `src/Calculator/EasterCalculator.php`, `src/Calculator/DeadlineCalculator.php`, `src/Resolver/HolidayResolver.php`, and `src/Resolver/CompensationDayResolver.php` matching the signatures and `@throws` annotations from `contracts/public-api.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Phase 1 completion — **BLOCKS all user stories**; T005 (ReferenceCalendarTest) must be created and confirmed FAILING before T006–T013 begin
- **US1 (Phase 3)**: Depends on Phase 2 completion; T014–T017 (tests) must FAIL before T018–T019 (implementation)
- **US2 (Phase 4)**: Depends on Phase 2 + US1 (reuses `WorkingDaysCalculator`); T021 must FAIL before T022–T023
- **US3 (Phase 5)**: Depends on Phase 2 + US1; T024–T025 must FAIL before T026–T027
- **US4 (Phase 6)**: Depends on Phase 2 + US1; T028–T029 must FAIL before T030
- **US5 (Phase 7)**: Depends on Phase 2 + US1; T031 must FAIL before T032–T033
- **Polish (Phase 8)**: Depends on all user story phases; T037 is the final gate

### User Story Dependencies

- **US1 (P1)**: Foundational complete → can start immediately; no dependency on other stories
- **US2 (P2)**: Foundational + US1 complete (needs `WorkingDaysCalculator` as host class)
- **US3 (P3)**: Foundational + US1 complete (extends `HolidayResolver` + `WorkingDaysCalculator`)
- **US4 (P4)**: Foundational + US1 complete (EasterCalculator already implemented; Phase 6 is verification-heavy)
- **US5 (P5)**: Foundational + US1 complete (`DeadlineCalculator` depends on `WorkingDaysCalculator`)
- **US2, US3, US4, US5 can be worked in parallel** once US1 is complete

### Within Each User Story

1. Tests MUST be written and confirmed FAILING before implementation
2. Models before services
3. Services/calculators before integration verification
4. Story complete and GREEN before advancing to next priority

### Parallel Opportunities

| Phase | Parallelizable tasks |
|-------|---------------------|
| Phase 1 | T003, T004 after T001–T002 |
| Phase 2 | T006, T007, T008, T009, T010, T011, T012 all parallel; T013 after T011 + T012 |
| Phase 3 | T014, T015, T016, T017 parallel; T018 parallel with tests; T019 after T013 + T018 |
| Phase 4 | T022 parallel with T021; T023 after T022 |
| Phase 5 | T024, T025 parallel |
| Phase 6 | T028, T029 parallel |
| Phase 7 | T032 parallel with T031 |
| Phase 8 | T034, T035, T036, T038 parallel; T037 after all |

---

## Parallel Execution Examples

### Parallel Example: Phase 2 Foundation Models

```bash
# All six tasks below can be assigned to different agents/developers simultaneously:
T006: src/Model/HolidayType.php
T007: src/Model/TermUnit.php
T008: src/Exception/InvalidDateRangeException.php
T009: src/Model/Holiday.php
T010: src/Model/WorkPeriod.php
T011: src/Calculator/EasterCalculator.php
T012: src/Resolver/CompensationDayResolver.php
# Then sequentially:
T013: src/Resolver/HolidayResolver.php  ← depends on T011 + T012
```

### Parallel Example: User Story 1 Tests

```bash
# Write these four test files in parallel before any implementation:
T014: tests/Unit/Calculator/EasterCalculatorTest.php
T015: tests/Unit/Resolver/CompensationDayResolverTest.php
T016: tests/Unit/Resolver/HolidayResolverTest.php
T017: tests/Unit/Calculator/WorkingDaysCalculatorTest.php
# Then implement (T018 can start while tests are being written):
T018: src/Model/WorkingDaysResult.php   ← parallel with test writing
T019: src/Calculator/WorkingDaysCalculator.php  ← after T013 + T018
```

### Parallel Example: Stories 2–5 after US1 completes

```bash
# Once US1 (Phase 3) is GREEN, all four stories can proceed in parallel:
Developer A → Phase 4 (US2): WorkingHoursResult + hours methods
Developer B → Phase 5 (US3): Government day injection
Developer C → Phase 6 (US4): Easter verification sweep
Developer D → Phase 7 (US5): Deadline model + DeadlineCalculator
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (T001–T004)
2. Create ReferenceCalendarTest, confirm FAIL (T005) — Constitution Principle VII gate
3. Complete Phase 2: Foundation models + resolvers (T006–T013)
4. Write US1 tests (T014–T017), confirm FAIL
5. Implement US1 (T018–T019)
6. **STOP and VALIDATE**: Run `vendor/bin/phpunit` → ReferenceCalendarTest must be GREEN (T020)
7. `$calculator->workingDaysInMonth(2026, 5)->workingDays === 18` ✅ — ready to demo/ship MVP

### Incremental Delivery

1. Phase 1 + Phase 2 → Foundation ready
2. Phase 3 (US1) → Test → Demo: "core working-days calculations" (**MVP**)
3. Phase 4 (US2) → Test → Demo: "working hours"
4. Phase 5 (US3) → Test → Demo: "live government bridge-day injection"
5. Phase 6 (US4) → Test → Demo: "verified Orthodox Easter algorithm"
6. Phase 7 (US5) → Test → Demo: "CPC art. 60 legal deadline calculator"
7. Phase 8 → Full suite GREEN → v1.0.0 release

### Parallel Team Strategy (2+ developers)

- **Dev A**: Phases 1 → 2 → 3 (MVP track)
- **Dev B** (starts after Phase 2): Phase 4 (US2) → Phase 5 (US3)
- **Dev C** (starts after Phase 2): Phase 6 (US4) → Phase 7 (US5)
- Dev A coordinates Phase 8 final validation

---

## Notes

- `declare(strict_types=1)` must appear in **every** `.php` file (plan.md Constitution Principle V)
- `CarbonImmutable` for all date properties; `CarbonPeriod` for date-range iteration (research.md §5)
- No associative arrays in any public method return type — always typed model objects (FR-013, SC-007)
- Easter holidays (`HolidayType::OrthodoxEaster`) are **never** subject to the compensation rule (research.md §3)
- Government days off are ephemeral — per-instance only, no persistence (spec assumption line 163)
- Year support range 2000–2100; `\InvalidArgumentException` for out-of-range inputs (data-model.md §Validation)
- `[P]` = different files, no blocking dependency between marked tasks — safe for parallel execution
- Each user story phase is independently completable and testable; validate at each checkpoint
- Commit after each task or logical group; do not merge incomplete stories

