<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use Closure;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Type\Bit;
use PhpDb\Sql\Type\BitVarying;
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
use PhpDb\Sql\Type\Varchar;
use PhpDb\Sql\TypeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Bit::class)]
#[CoversClass(BitVarying::class)]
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
#[CoversClass(Varchar::class)]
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
        yield 'varchar' => [new Varchar(
            length: 255,
        )];
        yield 'bit' => [new Bit(
            length: 8,
        )];
        yield 'bit varying' => [new BitVarying(
            length: 64,
        )];
        yield 'numeric' => [new Numeric(
            digits: 10,
            scale: 2,
        )];
        yield 'decimal' => [new Decimal(
            digits: 10,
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
        yield 'varchar length' => [
            static fn(): Varchar => new Varchar(
                length: 0,
            ),
            'CHARACTER VARYING length must be greater than zero; 0 given.',
        ];
        yield 'bit length' => [
            static fn(): Bit => new Bit(
                length: 0,
            ),
            'BIT length must be greater than zero; 0 given.',
        ];
        yield 'bit varying length' => [
            static fn(): BitVarying => new BitVarying(
                length: 0,
            ),
            'BIT VARYING length must be greater than zero; 0 given.',
        ];
        yield 'numeric digits' => [
            static fn(): Numeric => new Numeric(
                digits: 0,
            ),
            'NUMERIC precision must be greater than zero; 0 given.',
        ];
        yield 'numeric negative scale' => [
            static fn(): Numeric => new Numeric(
                digits: 5,
                scale: -1,
            ),
            'NUMERIC scale must be between 0 and the digits precision (5); -1 given.',
        ];
        yield 'numeric scale above digits' => [
            static fn(): Numeric => new Numeric(
                digits: 5,
                scale: 6,
            ),
            'NUMERIC scale must be between 0 and the digits precision (5); 6 given.',
        ];
        yield 'decimal digits' => [
            static fn(): Decimal => new Decimal(
                digits: 0,
            ),
            'DECIMAL precision must be greater than zero; 0 given.',
        ];
        yield 'decimal negative scale' => [
            static fn(): Decimal => new Decimal(
                digits: 5,
                scale: -1,
            ),
            'DECIMAL scale must be between 0 and the digits precision (5); -1 given.',
        ];
        yield 'decimal scale above digits' => [
            static fn(): Decimal => new Decimal(
                digits: 5,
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
    public function itAllowsSubclassHookOverridesForDriverValidation(): void
    {
        static::assertSame(10, (new VarcharWithMaxLength(10))->getLength());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('VARCHAR length must be greater than zero; 11 given.');

        new VarcharWithMaxLength(11);
    }

    #[Test]
    public function itCarriesDatetimeAttributes(): void
    {
        static::assertNull((new Time())->getPrecision());
        static::assertFalse((new Time())->withTimeZone());
        static::assertSame(
            3,
            (new Time(
                precision: 3,
            ))->getPrecision(),
        );
        static::assertTrue(
            (new Time(
                precision: 3,
                withTimeZone: true,
            ))->withTimeZone(),
        );
        static::assertNull((new Timestamp())->getPrecision());
        static::assertFalse((new Timestamp())->withTimeZone());
        static::assertSame(
            6,
            (new Timestamp(
                precision: 6,
            ))->getPrecision(),
        );
        static::assertTrue(
            (new Timestamp(
                precision: 6,
                withTimeZone: true,
            ))->withTimeZone(),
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

        static::assertSame(IntervalQualifier::DayToSecond, $interval->getQualifier());
        static::assertSame(2, $interval->getLeadingPrecision());
        static::assertSame(6, $interval->getFractionalPrecision());

        $year = new Interval(
            qualifier: IntervalQualifier::Year,
        );

        static::assertNull($year->getLeadingPrecision());
        static::assertNull($year->getFractionalPrecision());
    }

    #[Test]
    public function itCarriesLengthAndCharacterSetAttributes(): void
    {
        static::assertSame(
            10,
            (new Character(
                length: 10,
            ))->getLength(),
        );
        static::assertNull(
            (new Character(
                length: 10,
            ))->getCharacterSet(),
        );
        static::assertSame(
            'NATIONAL',
            (new Character(
                length: 10,
                characterSet: 'NATIONAL',
            ))->getCharacterSet(),
        );
        static::assertSame(1, (new Character())->getLength());
        static::assertSame(1, (new Bit())->getLength());
        static::assertSame(
            8,
            (new Bit(
                length: 8,
            ))->getLength(),
        );
        static::assertSame(
            64,
            (new BitVarying(
                length: 64,
            ))->getLength(),
        );
    }

    #[Test]
    public function itCarriesNumericAttributes(): void
    {
        $decimal = new Decimal(
            digits: 10,
            scale: 2,
        );

        static::assertSame(10, $decimal->getDigits());
        static::assertSame(2, $decimal->getScale());
        static::assertSame(
            0,
            (new Decimal(
                digits: 5,
            ))->getScale(),
        );
        $numeric = new Numeric(
            digits: 10,
            scale: 2,
        );
        static::assertSame(10, $numeric->getDigits());
        static::assertSame(2, $numeric->getScale());
        static::assertSame(
            0,
            (new Numeric(
                digits: 5,
            ))->getScale(),
        );
        static::assertNull((new Floating())->getPrecision());
        static::assertSame(
            24,
            (new Floating(
                precision: 24,
            ))->getPrecision(),
        );
    }

    #[Test]
    public function itCarriesVarcharAttributes(): void
    {
        static::assertSame(
            255,
            (new Varchar(
                length: 255,
            ))->getLength(),
        );
        static::assertNull(
            (new Varchar(
                length: 255,
            ))->getCharacterSet(),
        );
        static::assertSame(
            'NATIONAL',
            (new Varchar(
                length: 20,
                characterSet: 'NATIONAL',
            ))->getCharacterSet(),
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
