<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a schema-aware table identifier: a table name with an optional schema, table
 * prefix, and prefix separator.
 *
 * `PhpDb\Sql\TableIdentifier` is the implementation produced by `PhpDb\SchemaFactory`. AST nodes,
 * builders, and gateways type-hint this contract (docs/architecture.md section 12.10).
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
