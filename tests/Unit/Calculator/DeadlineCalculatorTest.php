<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Tests\Unit\Calculator;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Vesselind\WorkingDaysCalculator\Calculator\DeadlineCalculator;
use Vesselind\WorkingDaysCalculator\Calculator\WorkingDaysCalculator;
use Vesselind\WorkingDaysCalculator\Model\TermUnit;

class DeadlineCalculatorTest extends TestCase
{
    private DeadlineCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new DeadlineCalculator(new WorkingDaysCalculator());
    }

    // --- Day term ---

    public function testDayTerm1Day(): void
    {
        $start    = new CarbonImmutable('2025-01-01');
        $deadline = $this->calc->calculate($start, TermUnit::Day, 1);

        $this->assertSame('2025-01-01', $deadline->startDate->toDateString());
        $this->assertSame('2025-01-02', $deadline->rawExpiry->toDateString());
        // Jan 2 is a Thursday (working day)
        $this->assertSame('2025-01-02', $deadline->resolvedExpiry->toDateString());
    }

    public function testDayTerm30Days(): void
    {
        $start    = new CarbonImmutable('2025-01-01');
        $deadline = $this->calc->calculate($start, TermUnit::Day, 30);

        $this->assertSame('2025-01-31', $deadline->rawExpiry->toDateString());
        // Jan 31 is a Friday (working day in 2025)
        $this->assertSame('2025-01-31', $deadline->resolvedExpiry->toDateString());
    }

    // --- Week term ---

    public function testWeekTerm2Weeks(): void
    {
        $start    = new CarbonImmutable('2025-01-01');
        $deadline = $this->calc->calculate($start, TermUnit::Week, 2);

        // 2 weeks = 14 days: Jan 1 + 14 = Jan 15
        $this->assertSame('2025-01-15', $deadline->rawExpiry->toDateString());
        // Jan 15 = Wednesday (working day)
        $this->assertSame('2025-01-15', $deadline->resolvedExpiry->toDateString());
    }

    // --- Month term ---

    public function testMonthTerm1Month(): void
    {
        $start    = new CarbonImmutable('2025-01-01');
        $deadline = $this->calc->calculate($start, TermUnit::Month, 1);

        $this->assertSame('2025-02-01', $deadline->rawExpiry->toDateString());
    }

    public function testMonthTermShorterMonth(): void
    {
        // Jan 31 + 1 month → Feb 28 (February shorter month)
        $start    = new CarbonImmutable('2025-01-31');
        $deadline = $this->calc->calculate($start, TermUnit::Month, 1);

        $this->assertSame('2025-02-28', $deadline->rawExpiry->toDateString());
    }

    // --- Year term ---

    public function testYearTerm1Year(): void
    {
        $start    = new CarbonImmutable('2025-01-01');
        $deadline = $this->calc->calculate($start, TermUnit::Year, 1);

        // Same day+month in 2026
        $this->assertSame('2026-01-01', $deadline->rawExpiry->toDateString());
    }

    public function testYearTermLeapDayFeb29(): void
    {
        // Feb 29 leap year: 2024-02-29 + 1 year → 2025-02-28 (no Feb 29 in 2025)
        $start    = new CarbonImmutable('2024-02-29');
        $deadline = $this->calc->calculate($start, TermUnit::Year, 1);

        $this->assertSame('2025-02-28', $deadline->rawExpiry->toDateString());
    }

    // --- Non-working day advancement ---

    public function testExpiryOnSundayAdvancesToMonday(): void
    {
        // Find a Sunday expiry in 2026 that is not a holiday
        // Jun 1, 2026 = Monday. Jun 7 = Sunday.
        // Start on Jun 1, 1 week term → Jun 8 (Mon? No, week = 7 days = Jun 8 = Monday)
        // Actually: start Jun 1 + 7 days = Jun 8 = Monday (working day)
        // Let's use a case where expiry = Jun 7, 2026 (Sunday)
        // Start May 31, 2026 + 1 week = Jun 7 (Sunday)
        $start    = new CarbonImmutable('2026-05-31');
        $deadline = $this->calc->calculate($start, TermUnit::Week, 1);

        $this->assertSame('2026-06-07', $deadline->rawExpiry->toDateString());
        // Jun 7 = Sunday → advance to Mon Jun 8
        $this->assertSame('2026-06-08', $deadline->resolvedExpiry->toDateString());
    }

    public function testExpiryOnPublicHolidayAdvances(): void
    {
        // Expiry on Jan 1 (New Year's Day) should advance to next working day
        // Start on Dec 1, 2025 + 1 month = Jan 1, 2026 (Thursday, but it's New Year!)
        $start    = new CarbonImmutable('2025-12-01');
        $deadline = $this->calc->calculate($start, TermUnit::Month, 1);

        $this->assertSame('2026-01-01', $deadline->rawExpiry->toDateString());
        // Jan 1, 2026 = Thursday = New Year's Day → advance to Jan 2 (Fri, working day)
        $this->assertSame('2026-01-02', $deadline->resolvedExpiry->toDateString());
    }

    public function testExpiryWithinHolidayClusterAdvancesPastCluster(): void
    {
        // Good Friday 2025 = April 18. Start Feb 18, 2025 + 2 months = Apr 18.
        // Apr 18 = Good Friday (holiday). Apr 19 = Holy Saturday (holiday). Apr 20 = Easter Sunday (wknd).
        // Apr 21 = Easter Monday (holiday). Apr 22 = Tuesday → first working day.
        $start    = new CarbonImmutable('2025-02-18');
        $deadline = $this->calc->calculate($start, TermUnit::Month, 2);

        $this->assertSame('2025-04-18', $deadline->rawExpiry->toDateString());
        // Apr 18 = Good Friday, 19 = Holy Saturday (holiday), 20 = Easter Sunday (wknd),
        // Apr 21 = Easter Monday (holiday), Apr 22 = Tuesday (working day)
        $this->assertSame('2025-04-22', $deadline->resolvedExpiry->toDateString());
    }

    // --- Validation ---

    public function testThrowsForTermLengthZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Day, 0);
    }

    public function testThrowsForTermLengthNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->calculate(new CarbonImmutable('2025-01-01'), TermUnit::Day, -1);
    }
}

