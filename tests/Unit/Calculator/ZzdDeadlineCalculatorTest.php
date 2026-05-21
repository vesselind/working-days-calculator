<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Unit\Calculator;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Calculator\WorkingDaysCalculator;
use Vesselind\WorkingDaysCalculator\Calculator\ZzdDeadlineCalculator;
use Vesselind\WorkingDaysCalculator\Model\MonthAnchor;
use Vesselind\WorkingDaysCalculator\Model\TermUnit;

/**
 * Tests for ZzdDeadlineCalculator — ЗЗД art. 72.
 */
class ZzdDeadlineCalculatorTest extends TestCase
{
    private ZzdDeadlineCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new ZzdDeadlineCalculator(new WorkingDaysCalculator());
    }

    // -------------------------------------------------------------------------
    // Forward — Day terms
    // ЗЗД art. 72 §2: "не се брои денят на събитието ... от който започва да тече срокът"
    // -------------------------------------------------------------------------

    public function testForwardDayTerm1Day(): void
    {
        // Start day (Jan 1) is NOT counted; expires end of Jan 2
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Day, 1);

        $this->assertSame('2025-01-01', $deadline->referenceDate->toDateString());
        $this->assertSame('2025-01-02', $deadline->rawExpiry->toDateString());
        $this->assertSame('2025-01-02', $deadline->resolvedExpiry->toDateString()); // Thursday
    }

    public function testForwardDayTerm30Days(): void
    {
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Day, 30);

        $this->assertSame('2025-01-31', $deadline->rawExpiry->toDateString());
        $this->assertSame('2025-01-31', $deadline->resolvedExpiry->toDateString()); // Friday
    }

    // -------------------------------------------------------------------------
    // Forward — Week terms
    // ЗЗД art. 72 §1: "изтича в съответния ден на последната седмица"
    // -------------------------------------------------------------------------

    public function testForwardWeekTerm1Week(): void
    {
        // Jan 1, 2025 = Wednesday; +1 week = Jan 8 (Wednesday)
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Week, 1);

        $this->assertSame('2025-01-08', $deadline->rawExpiry->toDateString());
        $this->assertSame('2025-01-08', $deadline->resolvedExpiry->toDateString()); // Wednesday
    }

    public function testForwardWeekTerm2Weeks(): void
    {
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Week, 2);

        $this->assertSame('2025-01-15', $deadline->rawExpiry->toDateString());
        $this->assertSame('2025-01-15', $deadline->resolvedExpiry->toDateString()); // Wednesday
    }

    // -------------------------------------------------------------------------
    // Forward — Month terms
    // ЗЗД art. 72 §1: "изтича в съответното число на последния месец;
    //                  ако този месец няма съответно число, срокът изтича в последния му ден"
    // -------------------------------------------------------------------------

    public function testForwardMonthTerm1Month(): void
    {
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Month, 1);

        $this->assertSame('2025-02-01', $deadline->rawExpiry->toDateString());
    }

    public function testForwardMonthTermClampsToLastDayWhenMonthIsShorter(): void
    {
        // Jan 31 + 1 month → Feb 28 (February has no 31st day in 2025)
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-01-31'), TermUnit::Month, 1);

        $this->assertSame('2025-02-28', $deadline->rawExpiry->toDateString());
    }

    public function testForwardMonthTermLeapYear(): void
    {
        // Jan 31 + 1 month → Feb 29 in leap year 2024
        $deadline = $this->calc->calculate(new CarbonImmutable('2024-01-31'), TermUnit::Month, 1);

        $this->assertSame('2024-02-29', $deadline->rawExpiry->toDateString());
    }

    // -------------------------------------------------------------------------
    // Forward — Year terms
    // -------------------------------------------------------------------------

    public function testForwardYearTerm1Year(): void
    {
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-03-03'), TermUnit::Year, 1);

        $this->assertSame('2026-03-03', $deadline->rawExpiry->toDateString());
    }

    public function testForwardYearTermLeapDayFeb29(): void
    {
        // Feb 29 (leap) + 1 year → Feb 28 (no Feb 29 in 2025)
        $deadline = $this->calc->calculate(new CarbonImmutable('2024-02-29'), TermUnit::Year, 1);

        $this->assertSame('2025-02-28', $deadline->rawExpiry->toDateString());
    }

    // -------------------------------------------------------------------------
    // Non-working day advancement
    // ЗЗД art. 72 §2: "Когато последният ден от срока е неприсъствен,
    //                   срокът свършва в първия следващ присъствен ден."
    // -------------------------------------------------------------------------

    public function testExpiryOnSundayAdvancesToMonday(): void
    {
        // May 24, 2026 = Sunday; +1 week = May 31, 2026 (Sunday) → advance to Jun 1 (Monday)
        $deadline = $this->calc->calculate(new CarbonImmutable('2026-05-24'), TermUnit::Week, 1);

        $this->assertSame('2026-05-31', $deadline->rawExpiry->toDateString());      // Sunday
        $this->assertSame('2026-06-01', $deadline->resolvedExpiry->toDateString()); // Monday
    }

    public function testExpiryOnPublicHolidayAdvancesToNextWorkingDay(): void
    {
        // Dec 1, 2025 + 1 month = Jan 1, 2026 (New Year's Day) → advance to Jan 2 (Friday)
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-12-01'), TermUnit::Month, 1);

        $this->assertSame('2026-01-01', $deadline->rawExpiry->toDateString());
        $this->assertSame('2026-01-02', $deadline->resolvedExpiry->toDateString()); // Friday
    }

    public function testExpiryInHolidayClusterAdvancesPastCluster(): void
    {
        // Feb 18, 2025 + 2 months = Apr 18, 2025 (Good Friday)
        // Apr 19 = Holy Saturday, Apr 20 = Easter Sunday, Apr 21 = Easter Monday
        // First working day = Apr 22 (Tuesday)
        $deadline = $this->calc->calculate(new CarbonImmutable('2025-02-18'), TermUnit::Month, 2);

        $this->assertSame('2025-04-18', $deadline->rawExpiry->toDateString());
        $this->assertSame('2025-04-22', $deadline->resolvedExpiry->toDateString());
    }

    // -------------------------------------------------------------------------
    // Backward day terms (ЗЗД art. 72 §3)
    // "когато срокът изтича определено число дни преди известен ден,
    //  този ден, както и денят на изтичането на срока не се броят"
    // -------------------------------------------------------------------------

    public function testBackward3DaysBeforeTarget(): void
    {
        // 3 days before Jan 10, 2026 (Saturday):
        // rawExpiry = Jan 10 − 4 = Jan 6 (Tuesday)
        // Days strictly between Jan 6 and Jan 10: Jan 7, 8, 9 = 3 ✓
        $deadline = $this->calc->calculateBackward(new CarbonImmutable('2026-01-10'), 3);

        $this->assertSame('2026-01-10', $deadline->referenceDate->toDateString());
        $this->assertSame('2026-01-06', $deadline->rawExpiry->toDateString());
        $this->assertSame('2026-01-06', $deadline->resolvedExpiry->toDateString()); // Tuesday
    }

    public function testBackward1DayBeforeTarget(): void
    {
        // 1 day before Jan 14, 2026 (Wednesday):
        // rawExpiry = Jan 14 − 2 = Jan 12 (Monday, working day)
        // Days strictly between Jan 12 and Jan 14: Jan 13 = 1 ✓
        $deadline = $this->calc->calculateBackward(new CarbonImmutable('2026-01-14'), 1);

        $this->assertSame('2026-01-12', $deadline->rawExpiry->toDateString());
        $this->assertSame('2026-01-12', $deadline->resolvedExpiry->toDateString()); // Monday
    }

    public function testBackwardExpiryOnNonWorkingDayAdvancesForward(): void
    {
        // 2 days before Jan 14, 2026 (Wednesday):
        // rawExpiry = Jan 14 − 3 = Jan 11, 2026 (Sunday) → advance to Jan 12 (Monday)
        $deadline = $this->calc->calculateBackward(new CarbonImmutable('2026-01-14'), 2);

        $this->assertSame('2026-01-11', $deadline->rawExpiry->toDateString());      // Sunday
        $this->assertSame('2026-01-12', $deadline->resolvedExpiry->toDateString()); // Monday
    }

    // -------------------------------------------------------------------------
    // Month anchors (ЗЗД art. 72 §5)
    // -------------------------------------------------------------------------

    public function testMonthAnchorBeginning(): void
    {
        $resolved = $this->calc->resolveMonthAnchor(new CarbonImmutable('2025-03-15'), MonthAnchor::Beginning);

        $this->assertSame('2025-03-01', $resolved->toDateString());
    }

    public function testMonthAnchorMiddle(): void
    {
        $resolved = $this->calc->resolveMonthAnchor(new CarbonImmutable('2025-03-01'), MonthAnchor::Middle);

        $this->assertSame('2025-03-15', $resolved->toDateString());
    }

    public function testMonthAnchorEndOfShortMonth(): void
    {
        // Feb 2025 — not a leap year → last day = Feb 28
        $resolved = $this->calc->resolveMonthAnchor(new CarbonImmutable('2025-02-10'), MonthAnchor::End);

        $this->assertSame('2025-02-28', $resolved->toDateString());
    }

    public function testMonthAnchorEndOfLeapFebruary(): void
    {
        // Feb 2024 — leap year → last day = Feb 29
        $resolved = $this->calc->resolveMonthAnchor(new CarbonImmutable('2024-02-10'), MonthAnchor::End);

        $this->assertSame('2024-02-29', $resolved->toDateString());
    }

    public function testMonthAnchorEndOfDecember(): void
    {
        $resolved = $this->calc->resolveMonthAnchor(new CarbonImmutable('2025-12-05'), MonthAnchor::End);

        $this->assertSame('2025-12-31', $resolved->toDateString());
    }

    // -------------------------------------------------------------------------
    // Validation
    // -------------------------------------------------------------------------

    public function testThrowsForZeroTermLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Day, 0);
    }

    public function testThrowsForNegativeTermLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Day, -1);
    }

    public function testBackwardThrowsForZeroTermLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->calculateBackward(new CarbonImmutable('2025-01-10'), 0);
    }

    public function testBackwardThrowsForNegativeTermLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->calculateBackward(new CarbonImmutable('2025-01-10'), -5);
    }
}

