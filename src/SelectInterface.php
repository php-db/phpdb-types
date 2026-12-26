<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use PhpDb\Sql\Argument\LiteralInterface;
use PhpDb\Sql\Predicate\PredicateInterface;
use SortDirection;

/**
 * Contract for an immutable SELECT statement. Every fluent method returns a new instance.
 *
 * @api
 * @mago-expect lint:too-many-methods
 */
interface SelectInterface extends SqlInterface
{
    public static function create(): SelectInterface;

    /**
     * @param array<array-key, mixed> $columns list entries are expressions or identifier strings;
     *        a string key is the column alias
     */
    public function columns(array $columns): SelectInterface;

    public function from(ExpressionInterface|TableIdentifierInterface|string $table): SelectInterface;

    /**
     * @return list<array{expression: ExpressionInterface, alias: ?string}>
     */
    public function getColumns(): array;

    public function getFetchFirst(): ?SqlInterface;

    public function getFrom(): ExpressionInterface|TableIdentifierInterface|null;

    public function getOffset(): ?SqlInterface;

    /**
     * @return list<array{expression: ExpressionInterface, direction: ?SortDirection}>
     */
    public function getOrder(): array;

    public function getWhere(): ?PredicateInterface;

    public function limit(int|LiteralInterface $limit): SelectInterface;

    public function offset(int|LiteralInterface $offset): SelectInterface;

    /**
     * @param array<array-key, mixed> $order
     */
    public function order(array $order): SelectInterface;

    /**
     * @param PredicateInterface|array<array-key, mixed> $predicate
     */
    public function where(PredicateInterface|array $predicate): SelectInterface;
}
