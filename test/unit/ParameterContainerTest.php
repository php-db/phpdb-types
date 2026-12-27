<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\ParameterContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function iterator_to_array;

#[CoversClass(ParameterContainer::class)]
final class ParameterContainerTest extends TestCase
{
    #[Test]
    public function itKeepsValuesInPlaceholderOrder(): void
    {
        $first = new Value(
            value: 'first',
        );
        $second = new Value(
            value: 'second',
        );
        $container = new ParameterContainer($first, $second);

        static::assertCount(2, $container);
        static::assertSame([$first, $second], $container->toArray());
        static::assertSame([$first, $second], iterator_to_array($container));
    }

    #[Test]
    public function itSupportsAnEmptyContainer(): void
    {
        $container = new ParameterContainer();

        static::assertCount(0, $container);
        static::assertSame([], $container->toArray());
        static::assertSame([], iterator_to_array($container));
    }
}
