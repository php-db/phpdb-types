<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a schema-aware table identifier: a table name with an optional schema, table
 * prefix, and prefix separator.
 *
 * `PhpDb\Sql\TableIdentifier` is the transitional R&D implementation. The final 2.0 implementation
 * is expected to come from the `PhpDb\SchemaInterface` / `PhpDb\SchemaFactory` support migrating
 * into php-db (docs/architecture.md section 12.10); that implementation must preserve these
 * accessors.
 *
 * @api
 */
interface TableIdentifierInterface extends SqlInterface
{
    public const string SEPARATOR = '_';

    public function getPrefix(): ?string;

    public function getSchema(): ?string;

    public function getSeparator(): string;

    /**
     * Returns the table name with the prefix and separator applied when a prefix is set.
     */
    public function getTable(): string;

    /**
     * @return array{0: string, 1: null|string} the prefixed table name and the schema
     */
    public function getTableAndSchema(): array;

    /**
     * Returns the table name as given, without the prefix applied.
     */
    public function getUnprefixedTable(): string;
}
