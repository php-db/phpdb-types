<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Argument;

use PhpDb\Sql\Argument\Placeholder;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Placeholder::class)]
final class PlaceholderTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'leading digit' => ['1abc'];
        yield 'dash' => ['a-b'];
        yield 'space' => ['a b'];
        yield 'sql fragment' => ['x) OR (1=1'];
    }

    #[Test]
    public function itDescribesANamedPlaceholderByItsName(): void
    {
        $placeholder = Placeholder::named(
            name: 'status_1',
        );

        static::assertTrue($placeholder->isNamed());
        static::assertFalse($placeholder->isPositional());
        static::assertSame('status_1', $placeholder->getName());
        static::assertNull($placeholder->getOrdinal());
        static::assertSame(':status_1', $placeholder->describe());
    }

    #[Test]
    public function itDescribesAPositionalPlaceholderByItsZeroBasedOrdinal(): void
    {
        $placeholder = Placeholder::positional(
            ordinal: 0,
        );

        static::assertTrue($placeholder->isPositional());
        static::assertFalse($placeholder->isNamed());
        static::assertSame(0, $placeholder->getOrdinal());
        static::assertNull($placeholder->getName());
        static::assertSame('?1', $placeholder->describe());
        static::assertSame(
            '?3',
            Placeholder::positional(
                ordinal: 2,
            )->describe(),
        );
    }

    #[Test]
    public function itRejectsANegativeOrdinal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Placeholder ordinal must not be negative; -1 given.');

        Placeholder::positional(
            ordinal: -1,
        );
    }

    #[Test]
    #[DataProvider('invalidNames')]
    public function itRejectsInvalidNames(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        Placeholder::named(
            name: $name,
        );
    }
}
