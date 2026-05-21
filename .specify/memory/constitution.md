<!--
SYNC IMPACT REPORT
==================
Version change  : (blank template) → 1.0.0
Modified principles : N/A — initial population from template
Added sections  :
  - Core Principles (7 principles)
  - Technology Stack & Constraints
  - Development Workflow
  - Governance
Removed sections : N/A (template comments stripped)
Templates reviewed :
  ✅  .specify/templates/plan-template.md — Constitution Check section is generic; no
      outdated references; no changes needed.
  ✅  .specify/templates/spec-template.md — Generic user-story format; aligns with
      principle-driven requirements; no changes needed.
  ✅  .specify/templates/tasks-template.md — Phase structure and PHP-agnostic path
      conventions; no changes needed.
  ✅  No CLAUDE-specific or agent-specific hard-coded names found in any template.
Follow-up TODOs :
  - None. All placeholders resolved.
-->

# WorkingDaysCalculator Constitution

## Core Principles

### I. Standalone PHP Library Contract

The project MUST be delivered as a self-contained, framework-agnostic PHP library
installable via Composer (local path repository or Packagist). It MUST NOT depend
on any application framework (Laravel, Symfony, etc.) at runtime. All public-facing
functionality MUST be exposed through a clean, documented PHP API.

**Rationale**: Consumers must be able to integrate the library into any PHP
application or workflow tool (calendar generators, legal portals, HR systems) without
being forced to adopt an opinionated framework.

### II. Domain-Accurate Bulgarian Holiday Calculation (NON-NEGOTIABLE)

All holiday calculations MUST conform exactly to:

- **Labor Code art. 154** (Кодекс на труда, чл. 154) — the canonical list of
  official Bulgarian public holidays.
- **Art. 154 §2 weekend-shift rule** — when a fixed holiday falls on Saturday or
  Sunday, the first (or first two) following working day(s) MUST be treated as
  non-working. Easter holidays are explicitly excluded from this shift rule.
- **Orthodox Easter algorithm** — Easter date MUST be derived algorithmically using
  the Meeus/Julian calendar method and MUST be validated against the reference list
  at `http://5ko.free.fr/bg/easter.php`.
- **Government-announced days off** — the library MUST provide an API to inject
  arbitrary additional non-working days before any calculation (e.g., Council of
  Ministers one-off declarations per art. 154 §3).

**Rationale**: Legal accuracy is the core value proposition. Any deviation from the
statutory rules renders the library unsuitable for its purpose.

### III. Model-Driven Design — No Associative Arrays

Associative PHP arrays (`['key' => 'value']`) MUST NOT be used as data carriers
in any public API or internal domain logic. Every meaningful data structure MUST be
represented as a typed model class (value object, DTO, or entity) with declared
properties. Internal collection helpers may use indexed arrays of typed objects.

**Rationale**: Typed models enable IDE auto-complete, static analysis, and
refactoring safety. They make domain concepts explicit and eliminate the silent
failures caused by misspelled array keys.

### IV. PHP Enums for All Multiple-Option Domains

Wherever a value is drawn from a bounded set of options (e.g., period type:
years / months / weeks / days; day kind: working / weekend / holiday), a
`BackedEnum` or `UnitEnum` MUST be used instead of strings or integers.

**Rationale**: Enums are the idiomatic PHP 8.1+ way to model closed-world choices.
They are self-documenting, type-safe, and prevent invalid states from entering the
system.

### V. SOLID & Clean Architecture (NON-NEGOTIABLE)

The codebase MUST adhere to the SOLID principles at all times:

- **Single Responsibility** — each class has one reason to change.
- **Open/Closed** — behaviour is extended via composition, not conditionals.
- **Liskov Substitution** — contracts (interfaces) are honoured by all implementations.
- **Interface Segregation** — interfaces are narrow and role-specific.
- **Dependency Inversion** — high-level modules depend on abstractions, not concretions.

Carbon MUST be used for date arithmetic and formatting; wheel-reinvention of date
logic (day-of-week detection, month boundaries, leap-year checks) is prohibited.
No feature is added without a clear, justified architectural home.

**Rationale**: Clean architecture ensures the library remains maintainable and
extensible as Bulgarian law evolves and new calculation types are required.

### VI. Legal Compliance — Labor Code & Civil Procedural Code

Two distinct legal frameworks govern calculations:

1. **Working-day counting** — governed by Labor Code art. 154 (see Principle II).
   Standard working day = 8 hours; standard working week = Mon–Fri, 40 hours.

2. **Deadline calculation** — governed by Civil Procedural Code art. 60
   (Граждански процесуален кодекс, чл. 60):
   - Terms in years/months MUST expire on the corresponding date in the target
     year/month; if that date does not exist, the term expires on the last day of
     that month.
   - Terms in weeks MUST expire on the corresponding day of the target week.
   - Terms in days are counted from the day **after** the start date; the term
     expires at the end of the last day.
   - If the final day of a term is a non-working day, the term MUST extend to the
     next working day.

**Rationale**: The two frameworks have distinct rules. Mixing them or simplifying
either is a legal risk for consumers relying on the library for compliance.

### VII. Test-First Against Reference Calendars (NON-NEGOTIABLE)

Tests MUST be written before implementation code is considered complete. The
mandatory reference sources are:

- **https://kik-info.com/spravochnik/calendar/2025/** — authoritative working-day
  counts for 2025.
- **https://kik-info.com/spravochnik/calendar/2026/** — authoritative working-day
  counts for 2026.
- **http://5ko.free.fr/bg/easter.php** — Orthodox Easter dates for algorithmic
  verification.

All public calculation methods MUST have corresponding tests that assert correct
results for at least the 2025 and 2026 calendar years. Tests MUST fail before the
implementing code exists (Red-Green-Refactor cycle enforced).

**Rationale**: The reference calendars provide ground-truth validation that cannot
be faked by unit tests of internal logic alone. Regression against these calendars
is the only reliable proof of correctness.

## Technology Stack & Constraints

- **PHP**: `^8.2` — strict typing (`declare(strict_types=1)`) MUST be declared in
  every file.
- **Dependency manager**: Composer.
- **Date library**: `nesbot/carbon` (`^3.0` or latest stable) — the only permitted
  date-manipulation dependency.
- **Testing framework**: PHPUnit (latest stable compatible with PHP 8.2).
- **No framework runtime dependencies** — the library MUST work without Laravel,
  Symfony, or any other full-stack framework.
- **Minimum PHP version** MUST be enforced in `composer.json` via the `require`
  platform constraint.
- PHP 8.1+ `readonly` properties and constructor property promotion SHOULD be used
  in model classes to reinforce immutability.
- No global state, no static mutation; all services MUST be instantiatable and
  injectable.

## Development Workflow

1. **Spec before code** — every non-trivial feature starts with a spec describing
   the legal rule, expected behaviour, and acceptance scenarios.
2. **Test-first** — tests are written (and confirmed to fail) before implementation
   begins (Principle VII).
3. **Constitution check** — each implementation plan MUST verify compliance with
   all seven principles before Phase 0 research begins and again after Phase 1
   design.
4. **Incremental delivery** — features are delivered as independently testable
   increments: fixed holidays → weekend-shift rule → Easter → government-announced
   days → deadline calculation.
5. **Documentation** — a `README.md` MUST be maintained with: overview, feature
   list, installation via local Composer path repository, installation via
   Packagist, and usage examples covering all public APIs.
6. **Versioning** — Semantic Versioning (`MAJOR.MINOR.PATCH`). Breaking API changes
   increment MAJOR. New backwards-compatible features increment MINOR.
   Fixes/clarifications increment PATCH.

## Governance

This constitution supersedes all other practices, conventions, or informal agreements
for the WorkingDaysCalculator project. Amendments require:

1. A written rationale explaining the change and its impact.
2. A version bump following the semantic versioning policy in this document.
3. A review of all dependent templates and memory files to ensure consistency.
4. Update of `LAST_AMENDED_DATE` and `CONSTITUTION_VERSION` in this file.

All implementation plans and pull requests MUST demonstrate compliance with the
principles in this constitution. Non-compliance MUST be explicitly justified in a
Complexity Tracking table in the relevant plan.

Principle II (Domain-Accurate Holiday Calculation) and Principle VII
(Test-First Against Reference Calendars) are designated **NON-NEGOTIABLE**:
no waiver or exception is permitted without a major version bump to this constitution
and explicit written justification.

**Version**: 1.0.0 | **Ratified**: 2025-07-17 | **Last Amended**: 2025-07-17
