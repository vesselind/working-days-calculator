<?php
require 'vendor/autoload.php';

$calc = new \WorkingDays\Calculator\WorkingDaysCalculator();

echo "2025:\n";
$total25 = 0;
for ($m = 1; $m <= 12; $m++) {
    $r = $calc->workingDaysInMonth(2025, $m);
    $total25 += $r->workingDays;
    echo "Month $m: {$r->workingDays} working days (total={$r->totalCalendarDays}, weekends={$r->weekendDays}, holidays={$r->publicHolidayDays})\n";
}
echo "Total 2025: $total25\n\n";

echo "2026:\n";
$total26 = 0;
for ($m = 1; $m <= 12; $m++) {
    $r = $calc->workingDaysInMonth(2026, $m);
    $total26 += $r->workingDays;
    echo "Month $m: {$r->workingDays} working days\n";
}
echo "Total 2026: $total26\n";

// Also output holidays for April 2025 and April 2026 to verify Easter
echo "\nApril 2025 holidays:\n";
$period = \WorkingDays\Model\WorkPeriod::forMonth(2025, 4);
$holidays = $calc->holidaysInPeriod($period);
foreach ($holidays as $h) {
    echo "  {$h->date->toDateString()} {$h->name} ({$h->type->value})\n";
}

echo "\nApril 2026 holidays:\n";
$period = \WorkingDays\Model\WorkPeriod::forMonth(2026, 4);
$holidays = $calc->holidaysInPeriod($period);
foreach ($holidays as $h) {
    echo "  {$h->date->toDateString()} {$h->name} ({$h->type->value})\n";
}

