<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Argument;

use PhpDb\Sql\Argument\Literal;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function method_exists;

#[CoversClass(Literal::class)]
final class LiteralTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNumericText(): iterable
    {
        yield 'empty' => [''];
        yield 'string literal' => ["'abc'"];
        yield 'trailing quote' => ['1; DROP TABLE users'];
        yield 'exponent' => ['1e3'];
        yield 'leading dot' => ['.5'];
        yield 'comma' => ['1,5'];
        yield 'space' => ['1 2'];
        yield 'hex' => ['0x1F'];
        yield 'leading underscore' => ['_1'];
        yield 'trailing underscore' => ['1_'];
        yield 'consecutive underscores' => ['1__0'];
        yield 'underscore after sign' => ['+_1'];
        yield 'underscore before decimal point' => ['1_.0'];
        yield 'underscore after decimal point' => ['1._0'];
        yield 'trailing newline' => ["1\n"];
    }

    #[Test]
    public function itAcceptsUnderscoresBetweenDigits(): void
    {
        static::assertSame(
            '1_000',
            Literal::fromValidatedNumeric(
                digits: '1_000',
            )->getValue(),
        );
        static::assertSame(
            '-12_34.5_6',
            Literal::fromValidatedNumeric(
                digits: '-12_34.5_6',
            )->getValue(),
        );
        static::assertSame(
            '+1_0',
            Literal::fromValidatedNumeric(
                digits: '+1_0',
            )->getValue(),
        );
    }

    #[Test]
    public function itExposesOnlyClosedBuilderFactories(): void
    {
        static::assertSame(
            5,
            Literal::fromInt(
                value: 5,
            )->getValue(),
        );
        static::assertTrue(
            Literal::fromBool(
                value: true,
            )->getValue(),
        );
        static::assertFalse(
            Literal::fromBool(
                value: false,
            )->getValue(),
        );
        static::assertNull(Literal::fromNull()->getValue());
        static::assertSame(
            '12.50',
            Literal::fromValidatedNumeric(
                digits: '12.50',
            )->getValue(),
        );
        static::assertFalse(method_exists(Literal::class, 'fromString'));
        static::assertFalse(method_exists(Literal::class, 'fromFloat'));
    }

    #[Test]
    #[DataProvider('invalidNumericText')]
    public function itRejectsAnythingButSignedDigitsWithOptionalScale(string $digits): void
    {
        $this->expectException(InvalidArgumentException::class);

        Literal::fromValidatedNumeric(
            digits: $digits,
        );
    }
}
