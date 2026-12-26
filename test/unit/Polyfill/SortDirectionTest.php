<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Polyfill;

use PhpDb\Sql\Polyfill\SortDirection as NamespacedPolyfillSortDirection;
use PhpDb\Sql\SortDirection as NamespacedSortDirection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SortDirection;

use function array_map;
use function class_exists;
use function enum_exists;

final class SortDirectionTest extends TestCase
{
    #[Test]
    public function itDoesNotCreateNamespacedDuplicates(): void
    {
        static::assertFalse(enum_exists(NamespacedSortDirection::class));
        static::assertFalse(class_exists(NamespacedPolyfillSortDirection::class));
    }

    #[Test]
    public function itExposesTheTwoStandardCases(): void
    {
        static::assertTrue(enum_exists(SortDirection::class));

        $names = array_map(
            static fn(SortDirection $direction): string => $direction->name,
            SortDirection::cases(),
        );

        static::assertSame(['Ascending', 'Descending'], $names);
    }
}
