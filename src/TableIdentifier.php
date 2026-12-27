<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;

/**
 * Transitional schema-aware table identifier mirroring the historical phpdb accessor contract.
 *
 * The final 2.0 identifier is expected to come from the schema support migrating into php-db
 * (docs/architecture.md section 12.10). AST nodes, the query builder, and gateways type-hint
 * {@see TableIdentifierInterface}, not this class.
 *
 * @api
 */
final readonly class TableIdentifier implements ExpressionInterface, TableIdentifierInterface
{
    public function __construct(
        private string $table,
        private ?string $schema = null,
        private ?string $prefix = null,
        private string $separator = self::SEPARATOR,
    ) {
        if ('' === $table) {
            throw InvalidArgumentException::forEmptyTable();
        }

        if ('' === $schema) {
            throw InvalidArgumentException::forEmptySchema();
        }

        if ('' === $prefix) {
            throw InvalidArgumentException::forEmptyPrefix();
        }

        if ('' === $separator) {
            throw InvalidArgumentException::forEmptySeparator();
        }
    }

    #[Override]
    public function getPrefix(): ?string
    {
        return $this->prefix;
    }

    #[Override]
    public function getSchema(): ?string
    {
        return $this->schema;
    }

    #[Override]
    public function getSeparator(): string
    {
        return $this->separator;
    }

    #[Override]
    public function getTable(): string
    {
        if (null === $this->prefix) {
            return $this->table;
        }

        return $this->prefix . $this->separator . $this->table;
    }

    /**
     * @return array{0: string, 1: null|string}
     */
    #[Override]
    public function getTableAndSchema(): array
    {
        return [$this->getTable(), $this->schema];
    }

    #[Override]
    public function getUnprefixedTable(): string
    {
        return $this->table;
    }
}
