<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

/**
 * Named reference points within a calendar month per ЗЗД art. 72 para. 5.
 *
 *   "Под начало на месеца се разбира първото число,
 *    под среда на месеца — петнадесетото число и
 *    под край на месеца — последният ден на месеца."
 */
enum MonthAnchor: string
{
    /** Начало на месеца — 1st day */
    case Beginning = 'beginning';

    /** Среда на месеца — 15th day */
    case Middle = 'middle';

    /** Край на месеца — last day of the month */
    case End = 'end';
}

