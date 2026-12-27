<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use PhpDb\Sql\Type\IntervalQualifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(IntervalQualifier::class)]
final class IntervalQualifierTest extends TestCase
{
    /**
     * @return iterable<string, array{IntervalQualifier, bool, bool}>
     */
    public static function qualifiers(): iterable
    {
        yield 'YEAR' => [IntervalQualifier::Year, true, false];
        yield 'MONTH' => [IntervalQualifier::Month, true, false];
        yield 'DAY' => [IntervalQualifier::Day, true, false];
        yield 'HOUR' => [IntervalQualifier::Hour, true, false];
        yield 'MINUTE' => [IntervalQualifier::Minute, true, false];
        yield 'SECOND' => [IntervalQualifier::Second, false, true];
        yield 'YEAR TO MONTH' => [IntervalQualifier::YearToMonth, true, false];
        yield 'DAY TO HOUR' => [IntervalQualifier::DayToHour, true, false];
        yield 'DAY TO MINUTE' => [IntervalQualifier::DayToMinute, true, false];
        yield 'DAY TO SECOND' => [IntervalQualifier::DayToSecond, true, true];
        yield 'HOUR TO MINUTE' => [IntervalQualifier::HourToMinute, true, false];
        yield 'HOUR TO SECOND' => [IntervalQualifier::HourToSecond, true, true];
        yield 'MINUTE TO SECOND' => [IntervalQualifier::MinuteToSecond, true, true];
    }

    #[Test]
    #[DataProvider('qualifiers')]
    public function itReportsWhichPrecisionsEachQualifierAccepts(
        IntervalQualifier $qualifier,
        bool $leading,
        bool $fractional,
    ): void {
        static::assertSame($leading, $qualifier->allowsLeadingPrecision());
        static::assertSame($fractional, $qualifier->allowsFractionalSecondsPrecision());
    }
}
