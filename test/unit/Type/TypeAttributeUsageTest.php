<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
use PhpDb\Sql\Ddl\Column\Varchar;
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
    public function itDoesNotApplyParameterContractsToParameterlessTypes(): void
    {
        $types = [
            new Integer(),
            new SmallInteger(),
            new Real(),
            new DoublePrecision(),
            new Date(),
        ];

        foreach ($types as $type) {
            static::assertNotInstanceOf(LengthInterface::class, $type);
            static::assertNotInstanceOf(PrecisionInterface::class, $type);
            static::assertNotInstanceOf(ScaleInterface::class, $type);
        }
    }

    #[Test]
    public function itInheritsAttributeContractsOnValueTypes(): void
    {
        $numeric = new NumericValue(
            value: '12.50',
            precision: 5,
            scale: 2,
        );
        $decimal = new DecimalValue(
            value: '12.50',
            precision: 5,
            scale: 2,
        );
        $timestamp = new TimestampValue(
            value: '2026-12-28 12:30:00',
            precision: 6,
        );

        static::assertInstanceOf(PrecisionInterface::class, $numeric);
        static::assertInstanceOf(ScaleInterface::class, $numeric);
        static::assertSame(5, $numeric->precision);
        static::assertSame(2, $numeric->scale);

        static::assertInstanceOf(PrecisionInterface::class, $decimal);
        static::assertInstanceOf(ScaleInterface::class, $decimal);
        static::assertSame(5, $decimal->precision);
        static::assertSame(2, $decimal->scale);

        static::assertInstanceOf(PrecisionInterface::class, $timestamp);
        static::assertSame(6, $timestamp->precision);
    }

    #[Test]
    public function itKeepsDeclarationAttributeContractsOffVarcharValues(): void
    {
        $varchar = new VarcharValue(
            value: 'Ada',
        );

        static::assertInstanceOf(TypeInterface::class, $varchar);
        static::assertSame('VARCHAR', $varchar->keyword);
        static::assertNull($varchar->alias);
        static::assertSame('Ada', $varchar->value);
        static::assertNotInstanceOf(LengthInterface::class, $varchar);
        static::assertNotInstanceOf(CharacterSetInterface::class, $varchar);
        static::assertNotInstanceOf(CollationInterface::class, $varchar);
    }

    #[Test]
    public function itKeepsIntervalPrecisionFamilySpecific(): void
    {
        $interval = new Interval(
            qualifier: IntervalQualifier::DayToSecond,
            leadingPrecision: 2,
            fractionalPrecision: 6,
        );

        static::assertNotInstanceOf(PrecisionInterface::class, $interval);
        static::assertNotInstanceOf(ScaleInterface::class, $interval);
        static::assertSame(2, $interval->leadingPrecision);
        static::assertSame(6, $interval->fractionalPrecision);
    }

    #[Test]
    public function itLeavesOmittedOptionalPrecisionAsNull(): void
    {
        static::assertNull((new Floating())->precision);
        static::assertNull((new Time())->precision);
        static::assertNull((new Timestamp())->precision);
    }

    #[Test]
    public function itReadsLengthThroughTheLengthContract(): void
    {
        $character = new Character(
            length: 10,
        );

        static::assertInstanceOf(LengthInterface::class, $character);
        static::assertSame(10, $character->length);
    }

    #[Test]
    public function itReadsPrecisionAndScaleThroughTheirContractsOnExactNumericTypes(): void
    {
        $numeric = new Numeric(
            precision: 10,
            scale: 2,
        );
        $decimal = new Decimal(
            precision: 18,
            scale: 4,
        );

        static::assertInstanceOf(PrecisionInterface::class, $numeric);
        static::assertInstanceOf(ScaleInterface::class, $numeric);
        static::assertInstanceOf(PrecisionInterface::class, $decimal);
        static::assertInstanceOf(ScaleInterface::class, $decimal);
        static::assertSame(10, $this->precisionOf(
            type: $numeric,
        ));
        static::assertSame(2, $numeric->scale);
        static::assertSame(18, $decimal->precision);
        static::assertSame(4, $decimal->scale);
    }

    #[Test]
    public function itReadsPrecisionThroughThePrecisionContractOnApproximateAndTemporalTypes(): void
    {
        $floating = new Floating(
            precision: 24,
        );
        $time = new Time(
            precision: 3,
        );
        $timestamp = new Timestamp(
            precision: 6,
        );

        static::assertInstanceOf(PrecisionInterface::class, $floating);
        static::assertInstanceOf(PrecisionInterface::class, $time);
        static::assertInstanceOf(PrecisionInterface::class, $timestamp);
        static::assertNotInstanceOf(ScaleInterface::class, $floating);
        static::assertSame(24, $this->precisionOf(
            type: $floating,
        ));
        static::assertSame(3, $time->precision);
        static::assertSame(6, $timestamp->precision);
    }

    #[Test]
    public function itReadsVarcharDeclarationAttributesFromTheColumnType(): void
    {
        $varchar = new Varchar(
            length: 255,
            characterSet: 'utf8mb4',
            collation: 'utf8mb4_0900_ai_ci',
        );

        static::assertInstanceOf(LengthInterface::class, $varchar);
        static::assertInstanceOf(CharacterSetInterface::class, $varchar);
        static::assertInstanceOf(CollationInterface::class, $varchar);
        static::assertSame(255, $varchar->length);
        static::assertSame('utf8mb4', $varchar->characterSet);
        static::assertSame('utf8mb4_0900_ai_ci', $varchar->collation);
    }

    private function lengthOf(LengthInterface $type): ?int
    {
        return $type->length;
    }

    private function precisionOf(PrecisionInterface $type): ?int
    {
        return $type->precision;
    }
}
