<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Literal;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Literal\LiteralInterface;
use PhpDb\Sql\Literal\TypedLiteral;
use PhpDb\Sql\Type\Date;
use PhpDb\Sql\Type\Decimal;
use PhpDb\Sql\Type\Varchar;
use PhpDb\Sql\TypeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[CoversClass(TypedLiteral::class)]
final class LiteralTest extends TestCase
{
    /**
     * @return iterable<string, array{?TypeInterface, string|bool|null, string}>
     */
    public static function mismatchedValues(): iterable
    {
        yield 'untyped null given a string' => [
            null,
            'x',
            'Literal value must be null; string given.',
        ];
        yield 'string type given a bool' => [
            new Varchar(
                length: 1,
            ),
            true,
            'Literal value must be a string; bool given.',
        ];
        yield 'date type given a bool' => [
            new Date(),
            false,
            'Literal value must be a string; bool given.',
        ];
    }

    #[Test]
    public function itKeepsTheConstructorNonPublic(): void
    {
        static::assertTrue((new ReflectionMethod(TypedLiteral::class, '__construct'))->isPrivate());
    }

    #[Test]
    public function itPairsATypeDescriptorWithItsDecodedPayload(): void
    {
        $type = new Varchar(
            length: 7,
        );
        $value = "O'Brien";

        $literal = TypedLiteral::fromSql(
            type: $type,
            value: $value,
        );

        static::assertInstanceOf(LiteralInterface::class, $literal);
        static::assertSame($type, $literal->getType());
        static::assertSame($value, $literal->getValue());
    }

    #[Test]
    #[DataProvider('mismatchedValues')]
    public function itRejectsAPayloadThatDoesNotMatchItsType(
        ?TypeInterface $type,
        string|bool|null $value,
        string $message,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        TypedLiteral::fromSql($type, $value);
    }

    #[Test]
    public function itRepresentsUntypedNullLiterals(): void
    {
        $null = TypedLiteral::fromSql(null, null);

        static::assertNull($null->getType());
        static::assertNull($null->getValue());
    }

    #[Test]
    public function itRetainsNumericSpellingAndDecimalTypeAttributes(): void
    {
        $literal = TypedLiteral::fromSql(new Decimal(
            digits: 5,
            scale: 2,
        ), '12.50');
        $type = $literal->getType();

        static::assertInstanceOf(Decimal::class, $type);
        static::assertSame('12.50', $literal->getValue());
        static::assertSame(5, $type->getDigits());
        static::assertSame(2, $type->getScale());
    }
}
