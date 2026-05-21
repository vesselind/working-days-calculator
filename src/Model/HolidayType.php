<?php

declare(strict_types=1);

namespace Vesselind\WorkingDaysCalculator\Model;

enum HolidayType: string
{
    case Fixed               = 'fixed';
    case Compensation        = 'compensation';
    case OrthodoxEaster      = 'orthodox_easter';
    case GovernmentAnnounced = 'government_announced';
}

