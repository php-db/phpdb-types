<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
use PhpDb\Sql\Ddl\Column\Character as CharacterColumn;
use PhpDb\Sql\Ddl\Column\Decimal as DecimalColumn;
use PhpDb\Sql\Ddl\Column\Floating as FloatingColumn;
use PhpDb\Sql\Ddl\Column\Interval as IntervalColumn;
use PhpDb\Sql\Ddl\Column\Numeric as NumericColumn;
use PhpDb\Sql\Ddl\Column\Time as TimeColumn;
use PhpDb\Sql\Ddl\Column\Timestamp as TimestampColumn;
use PhpDb\Sql\Ddl\Column\Varchar;
use PhpDb\Sql\KeywordInterface;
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
use PhpDb\Sql\Type\Varchar as VarcharType;
use PhpDb\Sql\TypeInterface;
use PhpDb\Sql\Value\Decimal as DecimalValue;
use PhpDb\Sql\Value\Numeric as NumericValue;
use PhpDb\Sql\Value\Timestamp as TimestampValue;
use PhpDb\Sql\Value\Varchar as VarcharValue;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class TypeAttributeUsageTest extends TestCase
{
    #[Test]
    public function itAllowsColumnTypesToOptIntoTheContractsTheyCanExpress(): void
    {
        $character = new CharacterColumn(
            length: 10,
            characterSet: 'NATIONAL',
        );
        $numeric = new NumericColumn(
            precision: 10,
            scale: 2,
        );
        $decimal = new DecimalColumn(
            precision: 18,
            scale: 4,
        );
        $floating = new FloatingColumn(
            precision: 24,
        );
        $time = new TimeColumn(
            precision: 3,
            withTimeZone: true,
        );
        $timestamp = new TimestampColumn(
            precision: 6,
            withTimeZone: true,
        );
        $interval = new IntervalColumn(
            qualifier: IntervalQualifier::DayToSecond,
            leadingPrecision: 2,
            fractionalPrecision: 6,
        );

        static::assertInstanceOf(LengthInterface::class, $character);
        static::assertInstanceOf(CharacterSetInterface::class, $character);
        static::assertSame(10, $character->length);
        static::assertSame('NATIONAL', $character->characterSet);

        static::assertInstanceOf(PrecisionInterface::class, $numeric);
        static::assertInstanceOf(ScaleInterface::class, $numeric);
        static::assertSame(10, $numeric->precision);
        static::assertSame(2, $numeric->scale);

        static::assertInstanceOf(PrecisionInterface::class, $decimal);
        static::assertInstanceOf(ScaleInterface::class, $decimal);
        static::assertSame(18, $decimal->precision);
        static::assertSame(4, $decimal->scale);

        static::assertInstanceOf(PrecisionInterface::class, $floating);
        static::assertSame(24, $floating->precision);

        static::assertInstanceOf(PrecisionInterface::class, $time);
        static::assertSame(3, $time->precision);
        static::assertTrue($time->withTimeZone);

        static::assertInstanceOf(PrecisionInterface::class, $timestamp);
        static::assertSame(6, $timestamp->precision);
        static::assertTrue($timestamp->withTimeZone);

        static::assertNotInstanceOf(PrecisionInterface::class, $interval);
        static::assertNotInstanceOf(ScaleInterface::class, $interval);
        static::assertSame(IntervalQualifier::DayToSecond, $interval->qualifier);
        static::assertSame(2, $interval->leadingPrecision);
        static::assertSame(6, $interval->fractionalPrecision);
    }

    #[Test]
    public function itKeepsAttributeContractsOffValueTypes(): void
    {
        $values = [
            new NumericValue(
                value: '12.50',
            ),
            new DecimalValue(
                value: '12.50',
            ),
            new TimestampValue(
                value: '2026-12-28 12:30:00',
            ),
            new VarcharValue(
                value: 'Ada',
            ),
        ];

        foreach ($values as $value) {
            static::assertInstanceOf(TypeInterface::class, $value);
            static::assertNotInstanceOf(LengthInterface::class, $value);
            static::assertNotInstanceOf(PrecisionInterface::class, $value);
            static::assertNotInstanceOf(ScaleInterface::class, $value);
            static::assertNotInstanceOf(CharacterSetInterface::class, $value);
            static::assertNotInstanceOf(CollationInterface::class, $value);
        }
    }

    #[Test]
    public function itKeepsKeywordIdentityOnVarcharWithoutAdvertisingTheContract(): void
    {
        $type = new VarcharType();

        static::assertInstanceOf(TypeInterface::class, $type);
        static::assertNotInstanceOf(KeywordInterface::class, $type);
        static::assertSame('VARCHAR', $type->keyword);
        static::assertNull($type->alias);
        static::assertSame('VARCHAR', (string) $type);
    }

    #[Test]
    public function itKeepsTypeDescriptorsFreeOfAttributeAndKeywordContracts(): void
    {
        $types = [
            new Character(),
            new VarcharType(),
            new Numeric(),
            new Decimal(),
            new Integer(),
            new SmallInteger(),
            new Floating(),
            new Real(),
            new DoublePrecision(),
            new Date(),
            new Time(),
            new Timestamp(),
            new Interval(),
        ];

        foreach ($types as $type) {
            static::assertInstanceOf(TypeInterface::class, $type);
            static::assertNotInstanceOf(LengthInterface::class, $type);
            static::assertNotInstanceOf(PrecisionInterface::class, $type);
            static::assertNotInstanceOf(ScaleInterface::class, $type);
            static::assertNotInstanceOf(CharacterSetInterface::class, $type);
            static::assertNotInstanceOf(CollationInterface::class, $type);
            static::assertNotInstanceOf(KeywordInterface::class, $type);
        }
    }

    #[Test]
    public function itReadsVarcharDeclarationAttributesFromTheColumnType(): void
    {
        $varchar = new Varchar(
            length: 255,
            characterSet: 'utf8mb4',
            collation: 'utf8mb4_0900_ai_ci',
        );

        static::assertInstanceOf(KeywordInterface::class, $varchar);
        static::assertInstanceOf(LengthInterface::class, $varchar);
        static::assertInstanceOf(CharacterSetInterface::class, $varchar);
        static::assertInstanceOf(CollationInterface::class, $varchar);
        static::assertSame(255, $varchar->length);
        static::assertSame('utf8mb4', $varchar->characterSet);
        static::assertSame('utf8mb4_0900_ai_ci', $varchar->collation);
    }
}
