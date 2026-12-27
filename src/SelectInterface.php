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

    public function combine(
        SelectInterface $select,
        SetOperator $operator,
        ?Quantifier $quantifier = null,
    ): Combine;

    public function from(ExpressionInterface|TableIdentifierInterface|string $table): SelectInterface;

    /**
     * @return list<array{expression: ExpressionInterface, alias: ?string}>
     */
    public function getColumns(): array;

    public function getFetchFirst(): ?SqlInterface;

    public function getFrom(): ExpressionInterface|TableIdentifierInterface|null;

    /**
     * @return list<ExpressionInterface>
     */
    public function getGroup(): array;

    public function getHaving(): ?PredicateInterface;

    /**
     * @return list<array{
     *     table: ExpressionInterface|TableIdentifierInterface,
     *     on: ?ExpressionInterface,
     *     type: JoinType,
     * }>
     */
    public function getJoins(): array;

    public function getOffset(): ?SqlInterface;

    /**
     * @return list<array{expression: ExpressionInterface, direction: ?SortDirection}>
     */
    public function getOrder(): array;

    public function getQuantifier(): ?Quantifier;

    public function getWhere(): ?PredicateInterface;

    /**
     * @param array<array-key, mixed> $group
     */
    public function group(array $group): SelectInterface;

    /**
     * @param PredicateInterface|array<array-key, mixed> $predicate
     */
    public function having(PredicateInterface|array $predicate): SelectInterface;

    public function join(
        ExpressionInterface|TableIdentifierInterface|string $table,
        ?ExpressionInterface $on = null,
        JoinType $type = JoinType::Inner,
    ): SelectInterface;

    public function limit(int|LiteralInterface $limit): SelectInterface;

    public function offset(int|LiteralInterface $offset): SelectInterface;

    /**
     * @param array<array-key, mixed> $order
     */
    public function order(array $order): SelectInterface;

    public function quantifier(Quantifier $quantifier): SelectInterface;

    /**
     * @param PredicateInterface|array<array-key, mixed> $predicate
     */
    public function where(PredicateInterface|array $predicate): SelectInterface;
}
