<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

enum TermUnit: string
{
    case Year  = 'year';
    case Month = 'month';
    case Week  = 'week';
    case Day   = 'day';
}

