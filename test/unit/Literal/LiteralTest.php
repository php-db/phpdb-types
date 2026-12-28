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
    public function itRepresentsUntypedNullLiterals(): void
    {
        $null = TypedLiteral::fromSql(
            value: null,
        );

        static::assertNull($null->getValue());
    }

    #[Test]
    public function itRetainsNumericSpellingFromDecimalValues(): void
    {
        $literal = TypedLiteral::fromSql(
            value: new Value\Decimal(
                value: '12.50',
                precision: 5,
                scale: 2,
            ),
        );

        static::assertSame('12.50', $literal->getValue());
    }

    #[Test]
    public function itReturnsTheDecodedPayloadOfATypedValue(): void
    {
        $value = new Value\Varchar(
            value: "O'Brien",
        );

        $literal = TypedLiteral::fromSql(
            value: $value,
        );

        static::assertInstanceOf(LiteralInterface::class, $literal);
        static::assertSame("O'Brien", $literal->getValue());
    }
}
