<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Ddl\Column;

use Closure;
use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\Ddl\Column\Character;
use PhpDb\Sql\Ddl\Column\Decimal;
use PhpDb\Sql\Ddl\Column\Floating;
use PhpDb\Sql\Ddl\Column\Interval;
use PhpDb\Sql\Ddl\Column\Numeric;
use PhpDb\Sql\Ddl\Column\Time;
use PhpDb\Sql\Ddl\Column\Timestamp;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\ScaleInterface;
use PhpDb\Sql\Type\IntervalQualifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Character::class)]
#[CoversClass(Decimal::class)]
#[CoversClass(Floating::class)]
#[CoversClass(Interval::class)]
#[CoversClass(Numeric::class)]
#[CoversClass(Time::class)]
#[CoversClass(Timestamp::class)]
final class DdlColumnsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function invalidAttributes(): iterable
    {
        yield from self::invalidScalarAttributes();
        yield from self::invalidIntervalAttributes();
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    private static function invalidIntervalAttributes(): iterable
    {
        yield 'interval negative leading precision' => [
            static fn(): Interval => new Interval(
                qualifier: IntervalQualifier::Day,
                leadingPrecision: -1,
            ),
            'INTERVAL precision must not be negative; -1 given.',
        ];
        yield 'interval negative fractional precision' => [
            static fn(): Interval => new Interval(
                qualifier: IntervalQualifier::Second,
                fractionalPrecision: -1,
            ),
            'INTERVAL precision must not be negative; -1 given.',
        ];
        yield 'interval leading precision on second' => [
            static fn(): Interval => new Interval(
                qualifier: IntervalQualifier::Second,
                leadingPrecision: 2,
            ),
            'Interval qualifier "SECOND" does not accept a leading precision.',
        ];
        yield 'interval fractional precision on year' => [
            static fn(): Interval => new Interval(
                qualifier: IntervalQualifier::Year,
                fractionalPrecision: 2,
            ),
            'Interval qualifier "YEAR" does not accept a fractional seconds precision.',
        ];
        yield 'interval fractional precision on year to month' => [
            static fn(): Interval => new Interval(
                qualifier: IntervalQualifier::YearToMonth,
                fractionalPrecision: 2,
            ),
            'Interval qualifier "YEAR TO MONTH" does not accept a fractional seconds precision.',
        ];
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    private static function invalidScalarAttributes(): iterable
    {
        yield 'character length' => [
            static fn(): Character => new Character(
                length: 0,
            ),
            'CHARACTER length must be greater than zero; 0 given.',
        ];
        yield 'numeric precision' => [
            static fn(): Numeric => new Numeric(
                precision: 0,
            ),
            'NUMERIC precision must be greater than zero; 0 given.',
        ];
        yield 'numeric negative scale' => [
            static fn(): Numeric => new Numeric(
                precision: 5,
                scale: -1,
            ),
            'NUMERIC scale must be between 0 and the digits precision (5); -1 given.',
        ];
        yield 'numeric scale above precision' => [
            static fn(): Numeric => new Numeric(
                precision: 5,
                scale: 6,
            ),
            'NUMERIC scale must be between 0 and the digits precision (5); 6 given.',
        ];
        yield 'decimal precision' => [
            static fn(): Decimal => new Decimal(
                precision: 0,
            ),
            'DECIMAL precision must be greater than zero; 0 given.',
        ];
        yield 'decimal negative scale' => [
            static fn(): Decimal => new Decimal(
                precision: 5,
                scale: -1,
            ),
            'DECIMAL scale must be between 0 and the digits precision (5); -1 given.',
        ];
        yield 'decimal scale above precision' => [
            static fn(): Decimal => new Decimal(
                precision: 5,
                scale: 6,
            ),
            'DECIMAL scale must be between 0 and the digits precision (5); 6 given.',
        ];
        yield 'float precision' => [
            static fn(): Floating => new Floating(
                precision: 0,
            ),
            'FLOAT precision must be greater than zero; 0 given.',
        ];
        yield 'time precision' => [
            static fn(): Time => new Time(
                precision: -1,
            ),
            'TIME precision must not be negative; -1 given.',
        ];
        yield 'timestamp precision' => [
            static fn(): Timestamp => new Timestamp(
                precision: -1,
            ),
            'TIMESTAMP precision must not be negative; -1 given.',
        ];
    }

    #[Test]
    public function itCarriesCharacterAttributes(): void
    {
        $default  = new Character();
        $declared = new Character(
            length: 10,
            characterSet: 'NATIONAL',
        );

        static::assertInstanceOf(CharacterSetInterface::class, $default);
        static::assertInstanceOf(LengthInterface::class, $default);
        static::assertSame(1, $default->length);
        static::assertNull($default->characterSet);
        static::assertSame(10, $declared->length);
        static::assertSame('NATIONAL', $declared->characterSet);
    }

    #[Test]
    public function itCarriesExactNumericAttributes(): void
    {
        $numeric = new Numeric(
            precision: 10,
            scale: 2,
        );
        $decimal = new Decimal(
            precision: 18,
            scale: 4,
        );
        $defaultScale = new Decimal(
            precision: 5,
        );

        static::assertInstanceOf(PrecisionInterface::class, $numeric);
        static::assertInstanceOf(ScaleInterface::class, $numeric);
        static::assertSame(10, $numeric->precision);
        static::assertSame(2, $numeric->scale);
        static::assertInstanceOf(PrecisionInterface::class, $decimal);
        static::assertInstanceOf(ScaleInterface::class, $decimal);
        static::assertSame(18, $decimal->precision);
        static::assertSame(4, $decimal->scale);
        static::assertSame(0, $defaultScale->scale);
    }

    #[Test]
    public function itCarriesFloatingPrecision(): void
    {
        static::assertNull((new Floating())->precision);
        static::assertSame(
            24,
            (new Floating(
                precision: 24,
            ))->precision,
        );
        static::assertInstanceOf(PrecisionInterface::class, new Floating());
    }

    #[Test]
    public function itCarriesIntervalAttributes(): void
    {
        $interval = new Interval(
            qualifier: IntervalQualifier::DayToSecond,
            leadingPrecision: 2,
            fractionalPrecision: 6,
        );
        $year = new Interval(
            qualifier: IntervalQualifier::Year,
        );

        static::assertSame(IntervalQualifier::DayToSecond, $interval->qualifier);
        static::assertSame(2, $interval->leadingPrecision);
        static::assertSame(6, $interval->fractionalPrecision);
        static::assertSame(IntervalQualifier::Year, $year->qualifier);
        static::assertNull($year->leadingPrecision);
        static::assertNull($year->fractionalPrecision);
        static::assertNotInstanceOf(PrecisionInterface::class, $interval);
        static::assertNotInstanceOf(ScaleInterface::class, $interval);
    }

    #[Test]
    public function itCarriesTimeAndTimestampAttributes(): void
    {
        static::assertNull((new Time())->precision);
        static::assertFalse((new Time())->withTimeZone);
        $time = new Time(
            precision: 3,
            withTimeZone: true,
        );
        static::assertInstanceOf(PrecisionInterface::class, $time);
        static::assertSame(3, $time->precision);
        static::assertTrue($time->withTimeZone);

        static::assertNull((new Timestamp())->precision);
        static::assertFalse((new Timestamp())->withTimeZone);
        $timestamp = new Timestamp(
            precision: 6,
            withTimeZone: true,
        );
        static::assertInstanceOf(PrecisionInterface::class, $timestamp);
        static::assertSame(6, $timestamp->precision);
        static::assertTrue($timestamp->withTimeZone);
    }

    #[Test]
    public function itRejectsABlankCharacterSet(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Character set name must not be empty.');

        new Character(
            length: 10,
            characterSet: '   ',
        );
    }

    #[Test]
    #[DataProvider('invalidAttributes')]
    public function itRejectsInvalidAttributes(Closure $create, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $create();
    }
}
