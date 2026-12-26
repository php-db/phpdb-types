<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Literal;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Literal\BinaryLiteral;
use PhpDb\Sql\Literal\BooleanLiteral;
use PhpDb\Sql\Literal\DateLiteral;
use PhpDb\Sql\Literal\IntervalLiteral;
use PhpDb\Sql\Literal\NationalStringLiteral;
use PhpDb\Sql\Literal\NullLiteral;
use PhpDb\Sql\Literal\NumericLiteral;
use PhpDb\Sql\Literal\StringLiteral;
use PhpDb\Sql\Literal\TimeLiteral;
use PhpDb\Sql\Literal\TimestampLiteral;
use PhpDb\Sql\Literal\UnicodeStringLiteral;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[CoversClass(BinaryLiteral::class)]
#[CoversClass(BooleanLiteral::class)]
#[CoversClass(DateLiteral::class)]
#[CoversClass(IntervalLiteral::class)]
#[CoversClass(NationalStringLiteral::class)]
#[CoversClass(NullLiteral::class)]
#[CoversClass(NumericLiteral::class)]
#[CoversClass(StringLiteral::class)]
#[CoversClass(TimeLiteral::class)]
#[CoversClass(TimestampLiteral::class)]
#[CoversClass(UnicodeStringLiteral::class)]
final class LiteralTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidLiteralFactories(): iterable
    {
        yield 'numeric' => ['numeric'];
        yield 'binary' => ['binary'];
        yield 'interval' => ['interval'];
        yield 'interval precision' => ['interval-precision'];
    }

    #[Test]
    public function itCarriesIntervalValueQualifierAndPrecision(): void
    {
        $literal = IntervalLiteral::fromSql(
            value: '1-2',
            qualifier: 'YEAR TO MONTH',
            precision: null,
        );

        static::assertSame('1-2', $literal->getValue());
        static::assertSame('YEAR TO MONTH', $literal->getQualifier());
        static::assertNull($literal->getPrecision());
        static::assertSame(
            3,
            IntervalLiteral::fromSql(
                value: '90',
                qualifier: 'DAY',
                precision: 3,
            )->getPrecision(),
        );
    }

    #[Test]
    public function itCarriesTheDecodedContentForEveryLiteralKind(): void
    {
        static::assertSame("O'Brien", StringLiteral::fromSql("O'Brien")->getValue());
        static::assertSame("O'Brien", NationalStringLiteral::fromSql("O'Brien")->getValue());
        static::assertSame("O'Brien", UnicodeStringLiteral::fromSql("O'Brien")->getValue());
        static::assertSame('12.50', NumericLiteral::fromSql('12.50')->getDigits());
        static::assertTrue(BooleanLiteral::fromSql(true)->getValue());
        static::assertInstanceOf(NullLiteral::class, NullLiteral::fromSql());
        static::assertSame('2026-12-26', DateLiteral::fromSql('2026-12-26')->getValue());
        static::assertSame('12:30:00', TimeLiteral::fromSql('12:30:00')->getValue());
        static::assertSame('2026-12-26 12:30:00', TimestampLiteral::fromSql('2026-12-26 12:30:00')->getValue());
        static::assertSame('1A2F', BinaryLiteral::fromSql('1A2F')->getHexDigits());
    }

    #[Test]
    public function itKeepsEveryLiteralConstructorNonPublic(): void
    {
        $classes = [
            BinaryLiteral::class,
            BooleanLiteral::class,
            DateLiteral::class,
            IntervalLiteral::class,
            NationalStringLiteral::class,
            NullLiteral::class,
            NumericLiteral::class,
            StringLiteral::class,
            TimeLiteral::class,
            TimestampLiteral::class,
            UnicodeStringLiteral::class,
        ];

        foreach ($classes as $class) {
            static::assertTrue(
                (new ReflectionMethod($class, '__construct'))->isPrivate(),
                "{$class} constructor must be private",
            );
        }
    }

    #[Test]
    #[DataProvider('invalidLiteralFactories')]
    public function itRejectsTextOutsideItsClosedGrammar(string $factory): void
    {
        $this->expectException(InvalidArgumentException::class);

        match ($factory) {
            'numeric'            => NumericLiteral::fromSql('1; DROP TABLE users'),
            'binary'             => BinaryLiteral::fromSql("1A'"),
            'interval'           => IntervalLiteral::fromSql(
                value: '1',
                qualifier: 'DAY; DROP TABLE users',
            ),
            'interval-precision' => IntervalLiteral::fromSql(
                value: '1',
                qualifier: 'DAY',
                precision: -1,
            ),
        };
    }
}
