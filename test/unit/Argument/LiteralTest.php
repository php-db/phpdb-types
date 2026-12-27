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
