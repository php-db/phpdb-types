<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Value;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\Type;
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
#[CoversClass(Type\Varchar::class)]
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
            ),
            Type\Character::class,
            'ABC',
        ];
        yield 'varchar' => [
            new Value\Varchar(
                value: "O'Brien",
            ),
            Type\Varchar::class,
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
            ),
            Type\Numeric::class,
            '12.50',
        ];
        yield 'decimal' => [
            new Value\Decimal(
                value: '12.50',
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
    public function itExposesVarcharValueIdentityWithoutDeclarationAttributes(): void
    {
        $varchar = new Value\Varchar(
            value: 'ABC',
        );

        static::assertInstanceOf(Type\Varchar::class, $varchar);
        static::assertSame('VARCHAR', $varchar->keyword);
        static::assertNull($varchar->alias);
        static::assertSame('VARCHAR', (string) $varchar);
        static::assertSame('ABC', $varchar->value);
        static::assertNotInstanceOf(LengthInterface::class, $varchar);
        static::assertNotInstanceOf(CharacterSetInterface::class, $varchar);
        static::assertNotInstanceOf(CollationInterface::class, $varchar);
    }
}
