<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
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
        yield 'character' => [new Character()];
        yield 'numeric' => [new Numeric()];
        yield 'decimal' => [new Decimal()];
        yield 'smallint' => [new SmallInteger()];
        yield 'integer' => [new Integer()];
        yield 'floating' => [new Floating()];
        yield 'real' => [new Real()];
        yield 'double precision' => [new DoublePrecision()];
        yield 'date' => [new Date()];
        yield 'time' => [new Time()];
        yield 'timestamp' => [new Timestamp()];
        yield 'interval' => [new Interval()];
    }

    #[Test]
    #[DataProvider('descriptors')]
    public function everyDescriptorImplementsTheTypeContract(TypeInterface $type): void
    {
        static::assertInstanceOf(TypeInterface::class, $type);
    }

    #[Test]
    public function itKeepsTypeDescriptorsFreeOfAttributeAndKeywordContracts(): void
    {
        foreach (self::descriptors() as [$type]) {
            static::assertInstanceOf(TypeInterface::class, $type);
            static::assertNotInstanceOf(LengthInterface::class, $type);
            static::assertNotInstanceOf(PrecisionInterface::class, $type);
            static::assertNotInstanceOf(ScaleInterface::class, $type);
            static::assertNotInstanceOf(CharacterSetInterface::class, $type);
            static::assertNotInstanceOf(CollationInterface::class, $type);
            static::assertNotInstanceOf(KeywordInterface::class, $type);
        }
    }
}
