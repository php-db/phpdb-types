<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

/**
 * SQL interval qualifiers: the single datetime field or start-to-end field range of an interval
 * type.
 *
 * @api
 */
enum IntervalQualifier: string
{
    case Year           = 'YEAR';
    case Month          = 'MONTH';
    case Day            = 'DAY';
    case Hour           = 'HOUR';
    case Minute         = 'MINUTE';
    case Second         = 'SECOND';
    case YearToMonth    = 'YEAR TO MONTH';
    case DayToHour      = 'DAY TO HOUR';
    case DayToMinute    = 'DAY TO MINUTE';
    case DayToSecond    = 'DAY TO SECOND';
    case HourToMinute   = 'HOUR TO MINUTE';
    case HourToSecond   = 'HOUR TO SECOND';
    case MinuteToSecond = 'MINUTE TO SECOND';

    /**
     * A fractional seconds precision applies only when the interval ends in a SECOND field.
     */
    public function allowsFractionalSecondsPrecision(): bool
    {
        return match ($this) {
            self::Second, self::DayToSecond, self::HourToSecond, self::MinuteToSecond => true,
            default                                                                   => false,
        };
    }

    /**
     * A leading field precision applies to every qualifier whose first field is not SECOND.
     */
    public function allowsLeadingPrecision(): bool
    {
        return self::Second !== $this;
    }
}
