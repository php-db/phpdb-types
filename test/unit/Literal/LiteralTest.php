<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Literal;

use PhpDb\Sql\Literal\LiteralInterface;
use PhpDb\Sql\Literal\TypedLiteral;
use PhpDb\Sql\Value;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[CoversClass(TypedLiteral::class)]
final class LiteralTest extends TestCase
{
    #[Test]
    public function itKeepsTheConstructorNonPublic(): void
    {
        static::assertTrue((new ReflectionMethod(TypedLiteral::class, '__construct'))->isPrivate());
    }

    #[Test]
    public function itPairsATypedValueWithItsDecodedPayload(): void
    {
        $value = new Value\Varchar(
            value: "O'Brien",
            length: 7,
        );

        $literal = TypedLiteral::fromSql(
            value: $value,
        );

        static::assertInstanceOf(LiteralInterface::class, $literal);
        static::assertSame($value, $literal->getType());
        static::assertSame("O'Brien", $literal->getValue());
    }

    #[Test]
    public function itRepresentsUntypedNullLiterals(): void
    {
        $null = TypedLiteral::fromSql(
            value: null,
        );

        static::assertNull($null->getType());
        static::assertNull($null->getValue());
    }

    #[Test]
    public function itRetainsNumericSpellingAndDecimalTypeAttributes(): void
    {
        $literal = TypedLiteral::fromSql(
            value: new Value\Decimal(
                value: '12.50',
                digits: 5,
                scale: 2,
            ),
        );
        $type = $literal->getType();

        static::assertInstanceOf(Value\Decimal::class, $type);
        static::assertSame('12.50', $literal->getValue());
        static::assertSame(5, $type->getDigits());
        static::assertSame(2, $type->getScale());
    }
}
