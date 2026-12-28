<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Value;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\Type;
use PhpDb\Sql\Type\IntervalQualifier;
use PhpDb\Sql\TypeInterface;
use PhpDb\Sql\Value;
use PhpDb\Sql\ValueInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Value\Character::class)]
#[CoversClass(Value\Date::class)]
#[CoversClass(Value\Decimal::class)]
#[CoversClass(Value\DoublePrecision::class)]
#[CoversClass(Value\Floating::class)]
#[CoversClass(Value\Integer::class)]
#[CoversClass(Value\Interval::class)]
#[CoversClass(Value\Numeric::class)]
#[CoversClass(Value\Real::class)]
#[CoversClass(Value\SmallInteger::class)]
#[CoversClass(Value\Time::class)]
#[CoversClass(Value\Timestamp::class)]
#[CoversClass(Value\Varchar::class)]
#[CoversClass(Type\AbstractVarchar::class)]
final class ValueTypesTest extends TestCase
{
    /**
     * @return iterable<string, array{ValueInterface, class-string<TypeInterface>, string}>
     */
    public static function values(): iterable
    {
        yield from self::characterValues();
        yield from self::numericValues();
        yield from self::datetimeValues();
    }

    /**
     * @return iterable<string, array{ValueInterface, class-string<TypeInterface>, string}>
     */
    private static function characterValues(): iterable
    {
        yield 'character' => [
            new Value\Character(
                value: 'ABC',
                length: 3,
            ),
            Type\Character::class,
            'ABC',
        ];
        yield 'varchar' => [
            new Value\Varchar(
                value: "O'Brien",
            ),
            Type\AbstractVarchar::class,
            "O'Brien",
        ];
    }

    /**
     * @return iterable<string, array{ValueInterface, class-string<TypeInterface>, string}>
     */
    private static function datetimeValues(): iterable
    {
        yield 'date' => [
            new Value\Date(
                value: '2026-12-26',
            ),
            Type\Date::class,
            '2026-12-26',
        ];
        yield 'time' => [
            new Value\Time(
                value: '12:30:00',
            ),
            Type\Time::class,
            '12:30:00',
        ];
        yield 'timestamp' => [
            new Value\Timestamp(
                value: '2026-12-26 12:30:00',
            ),
            Type\Timestamp::class,
            '2026-12-26 12:30:00',
        ];
        yield 'interval' => [
            new Value\Interval(
                value: '1-2',
                qualifier: IntervalQualifier::YearToMonth,
            ),
            Type\Interval::class,
            '1-2',
        ];
    }

    /**
     * @return iterable<string, array{ValueInterface, class-string<TypeInterface>, string}>
     */
    private static function numericValues(): iterable
    {
        yield 'numeric' => [
            new Value\Numeric(
                value: '12.50',
                precision: 5,
                scale: 2,
            ),
            Type\Numeric::class,
            '12.50',
        ];
        yield 'decimal' => [
            new Value\Decimal(
                value: '12.50',
                precision: 5,
                scale: 2,
            ),
            Type\Decimal::class,
            '12.50',
        ];
        yield 'integer' => [
            new Value\Integer(
                value: '42',
            ),
            Type\Integer::class,
            '42',
        ];
        yield 'smallint' => [
            new Value\SmallInteger(
                value: '7',
            ),
            Type\SmallInteger::class,
            '7',
        ];
        yield 'floating' => [
            new Value\Floating(
                value: '1e3',
            ),
            Type\Floating::class,
            '1e3',
        ];
        yield 'real' => [
            new Value\Real(
                value: '1.5',
            ),
            Type\Real::class,
            '1.5',
        ];
        yield 'double precision' => [
            new Value\DoublePrecision(
                value: '2.5',
            ),
            Type\DoublePrecision::class,
            '2.5',
        ];
    }

    #[Test]
    #[DataProvider('values')]
    public function everyValueClassIsATypeAndAValue(ValueInterface $value, string $typeClass, string $payload): void
    {
        static::assertInstanceOf(TypeInterface::class, $value);
        static::assertInstanceOf($typeClass, $value);
        static::assertInstanceOf(ValueInterface::class, $value);
        static::assertSame($payload, $value->value);
    }

    #[Test]
    public function itCarriesCharacterAttributes(): void
    {
        $character = new Value\Character(
            value: 'ABC',
            length: 10,
            characterSet: 'NATIONAL',
        );
        static::assertSame(10, $character->length);
        static::assertSame('NATIONAL', $character->characterSet);

        static::assertSame(
            1,
            (new Value\Character(
                value: 'A',
            ))->length,
        );
    }

    #[Test]
    public function itCarriesNumericDatetimeAndIntervalAttributes(): void
    {
        $numeric = new Value\Numeric(
            value: '12.50',
            precision: 10,
            scale: 2,
        );
        static::assertSame(10, $numeric->precision);
        static::assertSame(2, $numeric->scale);

        $decimal = new Value\Decimal(
            value: '1.5',
            precision: 5,
        );
        static::assertSame(5, $decimal->precision);
        static::assertSame(0, $decimal->scale);

        static::assertSame(
            24,
            (new Value\Floating(
                value: '1e3',
                precision: 24,
            ))->precision,
        );

        $time = new Value\Time(
            value: '12:30:00.123',
            precision: 3,
            withTimeZone: true,
        );
        static::assertSame(3, $time->precision);
        static::assertTrue($time->withTimeZone);

        $timestamp = new Value\Timestamp(
            value: '2026-12-26 12:30:00+00:00',
            precision: 6,
            withTimeZone: true,
        );
        static::assertSame(6, $timestamp->precision);
        static::assertTrue($timestamp->withTimeZone);

        $interval = new Value\Interval(
            value: '1 02:03:04.5',
            qualifier: IntervalQualifier::DayToSecond,
            leadingPrecision: 2,
            fractionalPrecision: 6,
        );
        static::assertSame('1 02:03:04.5', $interval->value);
        static::assertSame(IntervalQualifier::DayToSecond, $interval->qualifier);
        static::assertSame(2, $interval->leadingPrecision);
        static::assertSame(6, $interval->fractionalPrecision);
    }

    #[Test]
    public function itExposesVarcharValueIdentityWithoutDeclarationAttributes(): void
    {
        $varchar = new Value\Varchar(
            value: 'ABC',
        );

        static::assertInstanceOf(Type\AbstractVarchar::class, $varchar);
        static::assertSame('VARCHAR', $varchar->keyword);
        static::assertNull($varchar->alias);
        static::assertSame('VARCHAR', (string) $varchar);
        static::assertSame('ABC', $varchar->value);
        static::assertNotInstanceOf(LengthInterface::class, $varchar);
        static::assertNotInstanceOf(CharacterSetInterface::class, $varchar);
        static::assertNotInstanceOf(CollationInterface::class, $varchar);
    }

    #[Test]
    public function itUsesParentTypeValidation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CHARACTER length must be greater than zero; 0 given.');

        new Value\Character(
            value: 'x',
            length: 0,
        );
    }
}
