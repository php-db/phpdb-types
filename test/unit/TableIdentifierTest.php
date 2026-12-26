<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TableIdentifier;
use PhpDb\Sql\TableIdentifierInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(TableIdentifier::class)]
final class TableIdentifierTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function emptyParts(): iterable
    {
        yield 'table' => [['table' => '']];
        yield 'schema' => [['table' => 'users', 'schema' => '']];
        yield 'prefix' => [['table' => 'users', 'prefix' => '']];
        yield 'separator' => [['table' => 'users', 'separator' => '']];
    }

    #[Test]
    public function itAppliesPrefixAndSeparatorToTheTableName(): void
    {
        $identifier = new TableIdentifier(
            table: 'users',
            schema: 'app',
            prefix: 'pre',
            separator: '_',
        );

        static::assertInstanceOf(TableIdentifierInterface::class, $identifier);
        static::assertSame('pre_users', $identifier->getTable());
        static::assertSame('users', $identifier->getUnprefixedTable());
        static::assertSame('app', $identifier->getSchema());
        static::assertSame('pre', $identifier->getPrefix());
        static::assertSame('_', $identifier->getSeparator());
        static::assertSame(['pre_users', 'app'], $identifier->getTableAndSchema());
    }

    #[Test]
    public function itLeavesTheTableUnprefixedWithoutAPrefix(): void
    {
        $identifier = new TableIdentifier(
            table: 'users',
        );

        static::assertSame('users', $identifier->getTable());
        static::assertNull($identifier->getSchema());
        static::assertNull($identifier->getPrefix());
        static::assertSame(TableIdentifierInterface::SEPARATOR, $identifier->getSeparator());
        static::assertSame(['users', null], $identifier->getTableAndSchema());
    }

    /**
     * @param array<string, string> $arguments
     */
    #[Test]
    #[DataProvider('emptyParts')]
    public function itRejectsEmptyTableSchemaPrefixAndSeparator(array $arguments): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TableIdentifier(...$arguments);
    }
}
