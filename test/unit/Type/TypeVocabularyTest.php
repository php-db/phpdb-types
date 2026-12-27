<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use Closure;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Type\BigInteger;
use PhpDb\Sql\Type\Binary;
use PhpDb\Sql\Type\BinaryLargeObject;
use PhpDb\Sql\Type\BinaryVarying;
use PhpDb\Sql\Type\Boolean;
use PhpDb\Sql\Type\Character;
use PhpDb\Sql\Type\CharacterLargeObject;
use PhpDb\Sql\Type\Date;
use PhpDb\Sql\Type\Decimal;
use PhpDb\Sql\Type\DoublePrecision;
use PhpDb\Sql\Type\Floating;
use PhpDb\Sql\Type\Integer;
use PhpDb\Sql\Type\Interval;
use PhpDb\Sql\Type\IntervalQualifier;
use PhpDb\Sql\Type\Json;
use PhpDb\Sql\Type\NationalCharacter;
use PhpDb\Sql\Type\NationalCharacterLargeObject;
use PhpDb\Sql\Type\NationalCharacterVarying;
use PhpDb\Sql\Type\Real;
use PhpDb\Sql\Type\SmallInteger;
use PhpDb\Sql\Type\Time;
use PhpDb\Sql\Type\Timestamp;
use PhpDb\Sql\Type\TimestampWithTimeZone;
use PhpDb\Sql\Type\TimeWithTimeZone;
use PhpDb\Sql\Type\Varchar;
use PhpDb\Sql\TypeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(BigInteger::class)]
#[CoversClass(Binary::class)]
#[CoversClass(BinaryLargeObject::class)]
#[CoversClass(BinaryVarying::class)]
#[CoversClass(Boolean::class)]
#[CoversClass(Character::class)]
#[CoversClass(CharacterLargeObject::class)]
#[CoversClass(Date::class)]
#[CoversClass(Decimal::class)]
#[CoversClass(DoublePrecision::class)]
#[CoversClass(Floating::class)]
#[CoversClass(Integer::class)]
#[CoversClass(Interval::class)]
#[CoversClass(Json::class)]
#[CoversClass(NationalCharacter::class)]
#[CoversClass(NationalCharacterLargeObject::class)]
#[CoversClass(NationalCharacterVarying::class)]
#[CoversClass(Real::class)]
#[CoversClass(SmallInteger::class)]
#[CoversClass(Time::class)]
#[CoversClass(Timestamp::class)]
#[CoversClass(TimestampWithTimeZone::class)]
#[CoversClass(TimeWithTimeZone::class)]
#[CoversClass(Varchar::class)]
final class TypeVocabularyTest extends TestCase
{
    /**
     * @return iterable<string, array{TypeInterface}>
     */
    public static function descriptors(): iterable
    {
        yield 'character' => [new Character(10)];
        yield 'varchar' => [new Varchar(255)];
        yield 'character large object' => [new CharacterLargeObject()];
        yield 'national character' => [new NationalCharacter(4)];
        yield 'national character varying' => [new NationalCharacterVarying(20)];
        yield 'national character large object' => [new NationalCharacterLargeObject()];
        yield 'binary' => [new Binary(16)];
        yield 'binary varying' => [new BinaryVarying(64)];
        yield 'binary large object' => [new BinaryLargeObject()];
        yield 'smallint' => [new SmallInteger()];
        yield 'integer' => [new Integer()];
        yield 'bigint' => [new BigInteger()];
        yield 'decimal' => [new Decimal(10, 2)];
        yield 'floating' => [new Floating()];
        yield 'real' => [new Real()];
        yield 'double precision' => [new DoublePrecision()];
        yield 'boolean' => [new Boolean()];
        yield 'date' => [new Date()];
        yield 'time' => [new Time()];
        yield 'time with time zone' => [new TimeWithTimeZone()];
        yield 'timestamp' => [new Timestamp()];
        yield 'timestamp with time zone' => [new TimestampWithTimeZone()];
        yield 'interval' => [new Interval(IntervalQualifier::DayToSecond, 2, 6)];
        yield 'json' => [new Json()];
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function invalidAttributes(): iterable
    {
        yield 'character length' => [
            static fn(): Character => new Character(0),
            'CHARACTER length must be greater than zero; 0 given.',
        ];
        yield 'varchar length' => [
            static fn(): Varchar => new Varchar(0),
            'CHARACTER VARYING length must be greater than zero; 0 given.',
        ];
        yield 'clob length' => [
            static fn(): CharacterLargeObject => new CharacterLargeObject(0),
            'CHARACTER LARGE OBJECT length must be greater than zero; 0 given.',
        ];
        yield 'nchar length' => [
            static fn(): NationalCharacter => new NationalCharacter(-1),
            'NATIONAL CHARACTER length must be greater than zero; -1 given.',
        ];
        yield 'nclob length' => [
            static fn(): NationalCharacterLargeObject => new NationalCharacterLargeObject(0),
            'NATIONAL CHARACTER LARGE OBJECT length must be greater than zero; 0 given.',
        ];
        yield 'binary length' => [
            static fn(): Binary => new Binary(0),
            'BINARY length must be greater than zero; 0 given.',
        ];
        yield 'varbinary length' => [
            static fn(): BinaryVarying => new BinaryVarying(0),
            'BINARY VARYING length must be greater than zero; 0 given.',
        ];
        yield 'blob length' => [
            static fn(): BinaryLargeObject => new BinaryLargeObject(0),
            'BINARY LARGE OBJECT length must be greater than zero; 0 given.',
        ];
        yield 'decimal digits' => [
            static fn(): Decimal => new Decimal(0),
            'DECIMAL precision must be greater than zero; 0 given.',
        ];
        yield 'decimal negative scale' => [
            static fn(): Decimal => new Decimal(5, -1),
            'DECIMAL scale must be between 0 and the digits precision (5); -1 given.',
        ];
        yield 'decimal scale above digits' => [
            static fn(): Decimal => new Decimal(5, 6),
            'DECIMAL scale must be between 0 and the digits precision (5); 6 given.',
        ];
        yield 'float precision' => [
            static fn(): Floating => new Floating(0),
            'FLOAT precision must be greater than zero; 0 given.',
        ];
        yield 'time precision' => [
            static fn(): Time => new Time(-1),
            'TIME precision must not be negative; -1 given.',
        ];
        yield 'time with time zone precision' => [
            static fn(): TimeWithTimeZone => new TimeWithTimeZone(-1),
            'TIME WITH TIME ZONE precision must not be negative; -1 given.',
        ];
        yield 'timestamp precision' => [
            static fn(): Timestamp => new Timestamp(-1),
            'TIMESTAMP precision must not be negative; -1 given.',
        ];
        yield 'timestamp with time zone precision' => [
            static fn(): TimestampWithTimeZone => new TimestampWithTimeZone(-1),
            'TIMESTAMP WITH TIME ZONE precision must not be negative; -1 given.',
        ];
        yield 'interval negative leading precision' => [
            static fn(): Interval => new Interval(IntervalQualifier::Day, leadingPrecision: -1),
            'INTERVAL precision must not be negative; -1 given.',
        ];
        yield 'interval negative fractional precision' => [
            static fn(): Interval => new Interval(IntervalQualifier::Second, fractionalPrecision: -1),
            'INTERVAL precision must not be negative; -1 given.',
        ];
        yield 'interval leading precision on second' => [
            static fn(): Interval => new Interval(IntervalQualifier::Second, leadingPrecision: 2),
            'Interval qualifier "SECOND" does not accept a leading precision.',
        ];
        yield 'interval fractional precision on year' => [
            static fn(): Interval => new Interval(IntervalQualifier::Year, fractionalPrecision: 2),
            'Interval qualifier "YEAR" does not accept a fractional seconds precision.',
        ];
        yield 'interval fractional precision on year to month' => [
            static fn(): Interval => new Interval(IntervalQualifier::YearToMonth, fractionalPrecision: 2),
            'Interval qualifier "YEAR TO MONTH" does not accept a fractional seconds precision.',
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
        static::assertNull((new Time())->getPrecision());
        static::assertSame(3, (new Time(3))->getPrecision());
        static::assertSame(3, (new TimeWithTimeZone(3))->getPrecision());
        static::assertNull((new Timestamp())->getPrecision());
        static::assertSame(6, (new Timestamp(6))->getPrecision());
        static::assertSame(6, (new TimestampWithTimeZone(6))->getPrecision());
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

        $year = new Interval(IntervalQualifier::Year);

        static::assertNull($year->getLeadingPrecision());
        static::assertNull($year->getFractionalPrecision());
    }

    #[Test]
    public function itCarriesLengthAttributes(): void
    {
        static::assertSame(10, (new Character(10))->getLength());
        static::assertSame(255, (new Varchar(255))->getLength());
        static::assertNull((new CharacterLargeObject())->getLength());
        static::assertSame(1024, (new CharacterLargeObject(1024))->getLength());
        static::assertSame(4, (new NationalCharacter(4))->getLength());
        static::assertSame(20, (new NationalCharacterVarying(20))->getLength());
        static::assertSame(2048, (new NationalCharacterLargeObject(2048))->getLength());
        static::assertNull((new NationalCharacterLargeObject())->getLength());
        static::assertSame(16, (new Binary(16))->getLength());
        static::assertSame(64, (new BinaryVarying(64))->getLength());
        static::assertSame(4096, (new BinaryLargeObject(4096))->getLength());
        static::assertNull((new BinaryLargeObject())->getLength());
    }

    #[Test]
    public function itCarriesNumericAttributes(): void
    {
        $decimal = new Decimal(10, 2);

        static::assertSame(10, $decimal->getDigits());
        static::assertSame(2, $decimal->getScale());
        static::assertSame(0, (new Decimal(5))->getScale());
        static::assertNull((new Floating())->getPrecision());
        static::assertSame(24, (new Floating(24))->getPrecision());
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
