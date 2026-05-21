# Feature Specification: Bulgarian Working Days PHP Library

**Feature Branch**: `001-bulgarian-working-days`

**Created**: 2025-01-30

**Status**: Draft

**Input**: User description: "Standalone PHP library for calculating working days and holidays/days off in Bulgaria according to Bulgarian regulations. Calculations available for year, month, week, or a range of selected dates."

---

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Calculate Working Days in a Month (Priority: P1)

A developer integrating this library into a payroll or HR application wants to know the exact number of working days in any given calendar month for Bulgaria. They call the library with a year and month and receive a result that correctly excludes weekends and all Bulgarian public holidays (including compensation days for holidays falling on weekends).

**Why this priority**: This is the core, most-requested calculation — used in payroll, leave management, HR reporting, and calendar generation. Without this, the library has no standalone value.

**Independent Test**: Can be fully tested by calling the "working days in month" method for May 2026 and verifying the result is 18, matching the reference calendar at kik-info.com/spravochnik/calendar/2026/.

**Acceptance Scenarios**:

1. **Given** the year 2026 and month May, **When** a developer requests working days for the month, **Then** the result is 18 working days with all weekend days and public holidays correctly excluded.
2. **Given** the year 2025 and month January, **When** a developer requests working days for the month, **Then** the result matches the reference calendar at kik-info.com/spravochnik/calendar/2025/ for January 2025.
3. **Given** a month where a fixed holiday falls on Saturday, **When** working days are calculated, **Then** the first following Monday is correctly treated as a non-working compensation day.
4. **Given** a month where two consecutive fixed holidays fall on Saturday and Sunday, **When** working days are calculated, **Then** both the following Monday and Tuesday are non-working compensation days.

---

### User Story 2 - Calculate Working Hours for Flexible Periods (Priority: P2)

A developer building time-tracking, project management, or reporting features wants to know the total working hours available in a given period — a single day, a month, a full year, or a custom date range — with all Bulgarian holidays correctly excluded.

**Why this priority**: Once monthly working days are reliable, working hours naturally follow. This unlocks payroll hour calculations, project estimation, and contractor billing — significantly expanding the library's usefulness.

**Independent Test**: Can be fully tested by requesting working hours for a full year (e.g., 2025) and verifying it equals (working days in 2025) × 8, cross-checked against the kik-info.com reference calendar.

**Acceptance Scenarios**:

1. **Given** a standard working day that is not a holiday, **When** a developer requests working hours for that day, **Then** the result is 8 hours.
2. **Given** a public holiday date, **When** a developer requests working hours for that day, **Then** the result is 0 hours.
3. **Given** the full year 2025, **When** a developer requests total working hours for the year, **Then** the result equals the sum of working days in each month multiplied by 8.
4. **Given** a custom date range spanning multiple months, **When** a developer requests working hours for that range, **Then** the result correctly aggregates working hours across all included days.

---

### User Story 3 - Inject Government-Announced Additional Days Off (Priority: P3)

A developer maintaining a live application wants the library to reflect government-announced ad-hoc non-working days (e.g., bridge days decreed by the Council of Ministers) in addition to the standard set of public holidays, so that all calculations stay accurate when such days are declared.

**Why this priority**: This separates a useful static reference library from a practically accurate production tool. Without this capability, the library becomes stale every time the government announces bridge days.

**Independent Test**: Can be fully tested by injecting a custom date as a government-announced day off and verifying that the working-days count for the affected month decreases by exactly 1.

**Acceptance Scenarios**:

1. **Given** a date that is normally a working day, **When** that date is registered as a government-announced day off, **Then** all subsequent working-day and working-hour calculations for any period containing that date treat it as non-working.
2. **Given** a government-announced day off that coincides with an already-non-working day (weekend or existing holiday), **When** working days are calculated, **Then** there is no double-deduction (the day is still counted as one non-working day).
3. **Given** multiple government-announced days off are injected, **When** a calculation spans all of them, **Then** each injected day is individually excluded from working day counts.

---

### User Story 4 - Calculate Orthodox Easter Dates (Priority: P4)

A developer or tester wants to verify that the library correctly computes Orthodox Easter for any given year, so that all four Easter-dependent holidays (Good Friday, Holy Saturday, Easter Sunday, Easter Monday) are reliably excluded from working-day calculations.

**Why this priority**: Orthodox Easter is a moving holiday central to Bulgarian public holiday law. An incorrect Easter date causes four wrong holiday exclusions per year. Accuracy here is foundational to the correctness of all other calculations.

**Independent Test**: Can be fully tested by running a test suite that compares the library's computed Easter dates against the reference list at http://5ko.free.fr/bg/easter.php for all listed years.

**Acceptance Scenarios**:

1. **Given** a specific year, **When** the library computes Orthodox Easter, **Then** the returned date matches the canonically correct date from the reference list.
2. **Given** a year where Easter falls in April, **When** working days for April are calculated, **Then** Good Friday, Holy Saturday, Easter Sunday, and Easter Monday are all excluded.
3. **Given** a year where Easter falls in May, **When** working days for both April and May are calculated, **Then** the Easter holidays are correctly split across the two months.

---

### User Story 5 - Calculate Legal Deadlines per Civil Procedural Code (Priority: P5)

A legal-tech developer or court management system needs to compute procedural deadlines that automatically shift to the next working day when the calculated expiry falls on a non-working day, per article 60 of the Bulgarian Civil Procedural Code.

**Why this priority**: This is a bonus feature with a narrower audience than the core calendar calculations, but it is a high-value addition for legal and public-administration applications.

**Independent Test**: Can be fully tested by providing a start date and a term of various types (years, months, weeks, days), verifying that expiry dates match manual calculations and correctly advance past non-working days.

**Acceptance Scenarios**:

1. **Given** a start date of 2025-01-01 and a term of 1 month, **When** the deadline is calculated, **Then** the expiry date is 2025-02-01 (or the next working day if 2025-02-01 is non-working).
2. **Given** a start date and a day-based term, **When** the deadline is calculated, **Then** counting begins from the day AFTER the start date.
3. **Given** a calculated expiry date that falls on a Sunday, **When** the deadline is resolved, **Then** the final deadline is Monday (or the next working day if Monday is also non-working).
4. **Given** a month-based term where the target month has fewer days than the start date's day, **When** the deadline is calculated, **Then** the expiry is the last day of the target month.
5. **Given** a year-based term, **When** the deadline is calculated, **Then** the expiry is the same day and month in the target year (or last day of that month if it doesn't exist).

---

### Edge Cases

- What happens when Orthodox Easter falls across an April/May month boundary?
- How does the library handle two consecutive fixed holidays both falling on weekends (two compensation days needed)?
- What happens when a government-announced day off coincides with an existing holiday or weekend — is there any double counting?
- How is February 29 (leap year) handled for year-based deadline terms when the expiry year is not a leap year?
- What happens when a deadline calculation results in a period with zero working days (e.g., an entire holiday week)?
- How does the library behave for year-boundary date ranges (e.g., December 28 to January 3)?
- What happens when requesting working days for a single day that is a public holiday?
- How does the library handle an empty or invalid date range (end date before start date)?

---

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The library MUST calculate the total number of working days in any specified calendar month.
- **FR-002**: The library MUST calculate the total number of working days in any specified calendar year.
- **FR-003**: The library MUST calculate the total number of working days for an arbitrary date range defined by a start date and an end date.
- **FR-004**: The library MUST calculate the total number of working hours for a single day, a calendar month, a calendar year, and an arbitrary date range, based on a standard 8-hour workday.
- **FR-005**: The library MUST exclude all fixed Bulgarian public holidays as defined in article 154 of the Labor Code from working-day counts: 1 January, 3 March, 1 May, 6 May, 24 May, 6 September, 22 September, 1 November, 24 December, 25 December, 26 December.
- **FR-006**: The library MUST implement the Orthodox Easter calculation algorithm and exclude Good Friday, Holy Saturday, Easter Sunday, and Easter Monday from working-day counts.
- **FR-007**: The library MUST implement the Saturday/Sunday holiday compensation rule (art. 154, para. 2 of the Labor Code): when a fixed public holiday (excluding Easter) falls on Saturday, the first following working day is non-working; when it falls on Sunday, the first following working day is non-working; when two consecutive holidays fall on Saturday and Sunday, the first two following working days are non-working.
- **FR-008**: The library MUST provide an interface to register additional government-announced days off that are then excluded from all working-day and working-hour calculations.
- **FR-009**: The library MUST return a list of all non-working days (weekends, public holidays, compensation days, government-announced days off) for any specified period.
- **FR-010**: The library MUST calculate legal deadlines per article 60 of the Civil Procedural Code for terms expressed in years, months, weeks, and days, including automatic advancement of the expiry date to the next working day when it falls on a non-working day.
- **FR-011**: Day-based deadline terms MUST begin counting from the day AFTER the start date.
- **FR-012**: Month and year deadline terms MUST use the last day of the target month when the target month has fewer days than the start day.
- **FR-013**: All data returned by the library MUST be encapsulated in typed model classes rather than associative arrays.
- **FR-014**: All multi-valued options or type identifiers MUST be represented as PHP Enums.

### Key Entities

- **Holiday**: Represents a single non-working holiday with its date, display name, type classification, and whether it is a compensation day derived from a weekend-falling fixed holiday.
- **HolidayType** *(Enum)*: Classifies holidays as Fixed (art. 154 Labor Code), OrthodoxEaster (one of the four Easter holidays), or GovernmentAnnounced (ad-hoc decree).
- **WorkPeriod**: Represents a date range (start date and end date) used as input for calculations.
- **WorkingDaysResult**: Encapsulates the outcome of a working-days calculation: total calendar days in period, working days count, weekend days count, public holidays count, and a list of Holiday objects.
- **WorkingHoursResult**: Encapsulates total working hours, working days, and the standard hours-per-day used in the calculation.
- **Deadline**: Represents a legal deadline with the original start date, the term type, the term length, the raw calculated expiry date, and the final resolved expiry date (adjusted for non-working days).
- **TermUnit** *(Enum)*: Specifies the unit for deadline terms — Year, Month, Week, Day.

---

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Working-day calculations for every month of 2025 and 2026 match 100% of the values shown on the reference calendars at kik-info.com/spravochnik/calendar/2025/ and kik-info.com/spravochnik/calendar/2026/.
- **SC-002**: Orthodox Easter dates computed by the library match 100% of the dates listed at http://5ko.free.fr/bg/easter.php for all years covered by that reference.
- **SC-003**: Deadline calculations correctly advance the expiry date to the next working day in 100% of cases where the raw expiry falls on a non-working day, verified by the test suite.
- **SC-004**: A developer can retrieve the working-days count for any calendar month with no more than 5 lines of code after installation.
- **SC-005**: Government-announced days off injected before a calculation are reflected in that calculation's result with zero additional configuration.
- **SC-006**: The library passes its full automated test suite with zero failures against all reference calendar data.
- **SC-007**: All returned results are encapsulated in typed model objects — no raw associative arrays are exposed in any public API method.

---

## Assumptions

- The standard workday duration is exactly 8 hours and the standard work week is Monday through Friday (40 hours per week). Reduced hours, overtime, and company-specific schedules are out of scope.
- "Day of the National Awakeners" (1 November) is treated as a public holiday that applies to all sectors, not just educational institutions. This is the conservative approach; users may opt to exclude it via a configuration flag in a future iteration.
- Calendar support range is any year from 2000 to 2100. The Orthodox Easter algorithm and all fixed-holiday rules are expected to produce correct results within this range.
- Government-announced days off are ephemeral and must be provided per instance or per calculation call. The library does not persist them between separate instantiations.
- The library operates on calendar dates only (no time-of-day, no time zones). All of Bulgaria uses one time zone (EET/EEST) and this does not affect date-based calculations.
- Partial working days (e.g., shortened hours before Christmas Eve) are out of scope for v1.
- The library is distributed as a Composer package targeting PHP 8.2+ and requires the Carbon date library as a dependency.
- Calendar generation (rendering, formatting) is out of scope; the library provides calculation data that can be used by a calendar-generation layer.
- Validation of input ranges (e.g., end date before start date) will result in a thrown exception with a descriptive message.

