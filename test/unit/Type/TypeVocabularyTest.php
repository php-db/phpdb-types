<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use Closure;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\ScaleInterface;
use PhpDb\Sql\Type\Character;
use PhpDb\Sql\Type\Date;
use PhpDb\Sql\Type\Decimal;
use PhpDb\Sql\Type\DoublePrecision;
use PhpDb\Sql\Type\Floating;
use PhpDb\Sql\Type\Integer;
use PhpDb\Sql\Type\Interval;
use PhpDb\Sql\Type\IntervalQualifier;
use PhpDb\Sql\Type\Numeric;
use PhpDb\Sql\Type\Real;
use PhpDb\Sql\Type\SmallInteger;
use PhpDb\Sql\Type\Time;
use PhpDb\Sql\Type\Timestamp;
use PhpDb\Sql\TypeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Character::class)]
#[CoversClass(Date::class)]
#[CoversClass(Decimal::class)]
#[CoversClass(DoublePrecision::class)]
#[CoversClass(Floating::class)]
#[CoversClass(Integer::class)]
#[CoversClass(Interval::class)]
#[CoversClass(Numeric::class)]
#[CoversClass(Real::class)]
#[CoversClass(SmallInteger::class)]
#[CoversClass(Time::class)]
#[CoversClass(Timestamp::class)]
final class TypeVocabularyTest extends TestCase
{
    /**
     * @return iterable<string, array{TypeInterface}>
     */
    public static function descriptors(): iterable
    {
        yield 'character' => [new Character(
            length: 10,
        )];
        yield 'numeric' => [new Numeric(
            precision: 10,
            scale: 2,
        )];
        yield 'decimal' => [new Decimal(
            precision: 10,
            scale: 2,
        )];
        yield 'smallint' => [new SmallInteger()];
        yield 'integer' => [new Integer()];
        yield 'floating' => [new Floating()];
        yield 'real' => [new Real()];
        yield 'double precision' => [new DoublePrecision()];
        yield 'date' => [new Date()];
        yield 'time' => [new Time()];
        yield 'timestamp' => [new Timestamp()];
        yield 'interval' => [new Interval(
            qualifier: IntervalQualifier::DayToSecond,
            leadingPrecision: 2,
            fractionalPrecision: 6,
        )];
    }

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
    #[DataProvider('descriptors')]
    public function everyDescriptorImplementsTheTypeContract(TypeInterface $type): void
    {
        static::assertInstanceOf(TypeInterface::class, $type);
    }

    #[Test]
    public function itCarriesDatetimeAttributes(): void
    {
        static::assertNull((new Time())->precision);
        static::assertFalse((new Time())->withTimeZone);
        static::assertSame(
            3,
            (new Time(
                precision: 3,
            ))->precision,
        );
        static::assertTrue(
            (new Time(
                precision: 3,
                withTimeZone: true,
            ))->withTimeZone,
        );
        static::assertNull((new Timestamp())->precision);
        static::assertFalse((new Timestamp())->withTimeZone);
        static::assertSame(
            6,
            (new Timestamp(
                precision: 6,
            ))->precision,
        );
        static::assertTrue(
            (new Timestamp(
                precision: 6,
                withTimeZone: true,
            ))->withTimeZone,
        );
    }

    #[Test]
    public function itCarriesIntervalAttributes(): void
    {
        $interval = new Interval(
            qualifier: IntervalQualifier::DayToSecond,
            leadingPrecision: 2,
            fractionalPrecision: 6,
        );

        static::assertSame(IntervalQualifier::DayToSecond, $interval->qualifier);
        static::assertSame(2, $interval->leadingPrecision);
        static::assertSame(6, $interval->fractionalPrecision);

        $year = new Interval(
            qualifier: IntervalQualifier::Year,
        );

        static::assertNull($year->leadingPrecision);
        static::assertNull($year->fractionalPrecision);
    }

    #[Test]
    public function itCarriesLengthAndCharacterSetAttributes(): void
    {
        static::assertSame(
            10,
            (new Character(
                length: 10,
            ))->length,
        );
        static::assertNull(
            (new Character(
                length: 10,
            ))->characterSet,
        );
        static::assertSame(
            'NATIONAL',
            (new Character(
                length: 10,
                characterSet: 'NATIONAL',
            ))->characterSet,
        );
        static::assertSame(1, (new Character())->length);
    }

    #[Test]
    public function itCarriesNumericAttributes(): void
    {
        $decimal = new Decimal(
            precision: 10,
            scale: 2,
        );

        static::assertSame(10, $decimal->precision);
        static::assertSame(2, $decimal->scale);
        static::assertSame(
            0,
            (new Decimal(
                precision: 5,
            ))->scale,
        );
        $numeric = new Numeric(
            precision: 10,
            scale: 2,
        );
        static::assertSame(10, $numeric->precision);
        static::assertSame(2, $numeric->scale);
        static::assertSame(
            0,
            (new Numeric(
                precision: 5,
            ))->scale,
        );
        static::assertNull((new Floating())->precision);
        static::assertSame(
            24,
            (new Floating(
                precision: 24,
            ))->precision,
        );
    }

    #[Test]
    public function itExposesTheAttributeContractsForEachFamily(): void
    {
        static::assertInstanceOf(LengthInterface::class, new Character());
        static::assertNotInstanceOf(PrecisionInterface::class, new Character());
        static::assertInstanceOf(PrecisionInterface::class, new Numeric(
            precision: 10,
        ));
        static::assertInstanceOf(ScaleInterface::class, new Numeric(
            precision: 10,
        ));
        static::assertInstanceOf(PrecisionInterface::class, new Decimal(
            precision: 10,
        ));
        static::assertInstanceOf(ScaleInterface::class, new Decimal(
            precision: 10,
        ));
        static::assertInstanceOf(PrecisionInterface::class, new Floating());
        static::assertInstanceOf(PrecisionInterface::class, new Time());
        static::assertInstanceOf(PrecisionInterface::class, new Timestamp());
        static::assertNotInstanceOf(ScaleInterface::class, new Floating());
        static::assertNotInstanceOf(PrecisionInterface::class, new Interval(
            qualifier: IntervalQualifier::Year,
        ));
        static::assertNotInstanceOf(LengthInterface::class, new Integer());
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
