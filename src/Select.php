<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use Override;
use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\LiteralInterface;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Predicate\In;
use PhpDb\Sql\Predicate\IsNull;
use PhpDb\Sql\Predicate\Operator;
use PhpDb\Sql\Predicate\PredicateInterface;
use PhpDb\Sql\Predicate\PredicateSet;
use SortDirection;

use function array_values;
use function count;
use function get_debug_type;
use function is_array;
use function is_int;
use function is_scalar;
use function is_string;

/**
 * Immutable SELECT statement prototype. Every fluent method returns a new instance.
 *
 * Prototype scope: columns, from, joins, where, group, having, order, limit, offset, quantifier,
 * and set operations through {@see Combine}. CTEs, window clauses, and grouping sets are planned
 * and not yet implemented.
 *
 * Strings in identifying positions are one identifier quoted whole. Expression positions accept
 * expression nodes only; array predicate values are the only place runtime scalars are accepted
 * and they become {@see Value} parameters.
 *
 * @api
 * @mago-expect lint:cyclomatic-complexity, lint:kan-defect, lint:too-many-methods
 */
final readonly class Select implements SelectInterface
{
    /**
     * @param list<array{expression: ExpressionInterface, alias: ?string}> $columns
     * @param list<array{
     *     table: ExpressionInterface|TableIdentifierInterface,
     *     on: ?ExpressionInterface,
     *     type: JoinType,
     * }> $joins
     * @param list<ExpressionInterface> $group
     * @param list<array{expression: ExpressionInterface, direction: ?SortDirection}> $order
     * @mago-expect lint:excessive-parameter-list
     */
    private function __construct(
        private array $columns = [],
        private ExpressionInterface|TableIdentifierInterface|null $from = null,
        private array $joins = [],
        private ?PredicateInterface $where = null,
        private array $group = [],
        private ?PredicateInterface $having = null,
        private ?Quantifier $quantifier = null,
        private array $order = [],
        private ?FetchFirst $fetchFirst = null,
        private ?Offset $offset = null,
    ) {}

    #[Override]
    public static function create(): SelectInterface
    {
        return new self();
    }

    /**
     * @param array<array-key, mixed> $columns
     *
     * @return list<array{expression: ExpressionInterface, alias: ?string}>
     */
    private static function normalizeColumns(array $columns): array
    {
        $normalized = [];

        foreach ($columns as $key => $column) {
            $expression = match (true) {
                '*' === $column                        => new Wildcard(),
                is_string($column)                     => new Identifier(
                    name: $column,
                ),
                $column instanceof ExpressionInterface => $column,
                default                                => throw InvalidArgumentException::forUnsupportedColumnValue(
                    type: get_debug_type($column),
                ),
            };

            $normalized[] = [
                'expression' => $expression,
                'alias'      => is_string($key) ? $key : null,
            ];
        }

        return $normalized;
    }

    /**
     * @param array<array-key, mixed> $group
     *
     * @return list<ExpressionInterface>
     */
    private static function normalizeGroup(array $group): array
    {
        $normalized = [];

        foreach ($group as $entry) {
            $normalized[] = match (true) {
                is_string($entry)                     => new Identifier(
                    name: $entry,
                ),
                $entry instanceof ExpressionInterface => $entry,
                default                               => throw InvalidArgumentException::forUnsupportedGroupValue(
                    type: get_debug_type($entry),
                ),
            };
        }

        return $normalized;
    }

    /**
     * @param array<array-key, mixed> $order
     *
     * @return list<array{expression: ExpressionInterface, direction: ?SortDirection}>
     */
    private static function normalizeOrder(array $order): array
    {
        $normalized = [];

        foreach ($order as $key => $value) {
            if (is_string($key) && $value instanceof SortDirection) {
                $normalized[] = [
                    'expression' => new Identifier(
                        name: $key,
                    ),
                    'direction'  => $value,
                ];

                continue;
            }

            if (is_int($key) && $value instanceof ExpressionInterface) {
                $normalized[] = [
                    'expression' => $value,
                    'direction'  => null,
                ];

                continue;
            }

            if (is_int($key) && is_string($value)) {
                $normalized[] = [
                    'expression' => new Identifier(
                        name: $value,
                    ),
                    'direction'  => null,
                ];

                continue;
            }

            throw InvalidArgumentException::forInvalidOrderEntry();
        }

        return $normalized;
    }

    /**
     * @param PredicateInterface|array<array-key, mixed> $predicate
     */
    private static function normalizePredicate(PredicateInterface|array $predicate): PredicateInterface
    {
        if ($predicate instanceof PredicateInterface) {
            return $predicate;
        }

        $predicates = [];

        foreach ($predicate as $key => $value) {
            if (is_int($key)) {
                if (! $value instanceof PredicateInterface) {
                    throw InvalidArgumentException::forUnsupportedPredicateValue(
                        type: get_debug_type($value),
                    );
                }

                $predicates[] = $value;

                continue;
            }

            $predicates[] = self::predicateForValue(
                left: new Identifier(
                    name: $key,
                ),
                value: $value,
            );
        }

        $first = $predicates[0] ?? throw InvalidArgumentException::forEmptyPredicateSet();

        if (1 === count($predicates)) {
            return $first;
        }

        return PredicateSet::and(...$predicates);
    }

    private static function predicateForValue(ExpressionInterface $left, mixed $value): PredicateInterface
    {
        if (null === $value) {
            return new IsNull(
                left: $left,
            );
        }

        if (is_array($value)) {
            return new In(
                left: $left,
                values: self::valueNodes(
                    values: $value,
                ),
            );
        }

        if ($value instanceof ExpressionInterface) {
            return new Operator(
                left: $left,
                operator: '=',
                right: $value,
            );
        }

        if (is_scalar($value)) {
            return new Operator(
                left: $left,
                operator: '=',
                right: new Value(
                    value: $value,
                ),
            );
        }

        throw InvalidArgumentException::forUnsupportedPredicateValue(
            type: get_debug_type($value),
        );
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return list<Value>
     */
    private static function valueNodes(array $values): array
    {
        $nodes = [];

        foreach (array_values($values) as $value) {
            $nodes[] = new Value(
                value: $value,
            );
        }

        return $nodes;
    }

    /**
     * @param array<array-key, mixed> $columns list entries are expressions or identifier strings;
     *        a string key is the column alias
     */
    #[Override]
    public function columns(array $columns): SelectInterface
    {
        return new self(
            columns: self::normalizeColumns(
                columns: $columns,
            ),
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    #[Override]
    public function combine(
        SelectInterface $select,
        SetOperator $operator,
        ?Quantifier $quantifier = null,
    ): Combine {
        return new Combine(
            left: $this,
            right: $select,
            operator: $operator,
            quantifier: $quantifier,
        );
    }

    #[Override]
    public function from(ExpressionInterface|TableIdentifierInterface|string $table): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: is_string($table)
                ? new Identifier(
                    name: $table,
                )
                : $table,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    /**
     * @return list<array{expression: ExpressionInterface, alias: ?string}>
     */
    #[Override]
    public function getColumns(): array
    {
        return $this->columns;
    }

    #[Override]
    public function getFetchFirst(): ?SqlInterface
    {
        return $this->fetchFirst;
    }

    #[Override]
    public function getFrom(): ExpressionInterface|TableIdentifierInterface|null
    {
        return $this->from;
    }

    /**
     * @return list<ExpressionInterface>
     */
    #[Override]
    public function getGroup(): array
    {
        return $this->group;
    }

    #[Override]
    public function getHaving(): ?PredicateInterface
    {
        return $this->having;
    }

    /**
     * @return list<array{
     *     table: ExpressionInterface|TableIdentifierInterface,
     *     on: ?ExpressionInterface,
     *     type: JoinType,
     * }>
     */
    #[Override]
    public function getJoins(): array
    {
        return $this->joins;
    }

    #[Override]
    public function getOffset(): ?SqlInterface
    {
        return $this->offset;
    }

    /**
     * @return list<array{expression: ExpressionInterface, direction: ?SortDirection}>
     */
    #[Override]
    public function getOrder(): array
    {
        return $this->order;
    }

    #[Override]
    public function getQuantifier(): ?Quantifier
    {
        return $this->quantifier;
    }

    #[Override]
    public function getWhere(): ?PredicateInterface
    {
        return $this->where;
    }

    #[Override]
    public function group(array $group): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: [
                ...$this->group,
                ...self::normalizeGroup(
                    group: $group,
                ),
            ],
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    #[Override]
    public function having(PredicateInterface|array $predicate): SelectInterface
    {
        $normalized = self::normalizePredicate(
            predicate: $predicate,
        );
        $having = null === $this->having ? $normalized : PredicateSet::and($this->having, $normalized);

        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    #[Override]
    public function join(
        ExpressionInterface|TableIdentifierInterface|string $table,
        ?ExpressionInterface $on = null,
        JoinType $type = JoinType::Inner,
    ): SelectInterface {
        if (JoinType::Cross === $type && null !== $on) {
            throw InvalidArgumentException::forUnexpectedJoinCondition(
                joinType: $type->value,
            );
        }

        if (JoinType::Cross !== $type && null === $on) {
            throw InvalidArgumentException::forMissingJoinCondition(
                joinType: $type->value,
            );
        }

        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: [
                ...$this->joins,
                [
                    'table' => is_string($table)
                        ? new Identifier(
                            name: $table,
                        )
                        : $table,
                    'on'    => $on,
                    'type'  => $type,
                ],
            ],
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    #[Override]
    public function limit(int|LiteralInterface $limit): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: new FetchFirst(
                count: $limit,
            ),
            offset: $this->offset,
        );
    }

    #[Override]
    public function offset(int|LiteralInterface $offset): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: new Offset(
                count: $offset,
            ),
        );
    }

    /**
     * @param array<array-key, mixed> $order string key mapped to a SortDirection case, or a list
     *        entry that is an expression node or identifier string
     */
    #[Override]
    public function order(array $order): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: self::normalizeOrder(
                order: $order,
            ),
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    #[Override]
    public function quantifier(Quantifier $quantifier): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $this->where,
            group: $this->group,
            having: $this->having,
            quantifier: $quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    /**
     * @param PredicateInterface|array<array-key, mixed> $predicate a predicate, or an array whose
     *        string keys are identifiers and whose scalar, null, or list values become bound
     *        parameters
     */
    #[Override]
    public function where(PredicateInterface|array $predicate): SelectInterface
    {
        $normalized = self::normalizePredicate(
            predicate: $predicate,
        );
        $where = null === $this->where ? $normalized : PredicateSet::and($this->where, $normalized);

        return new self(
            columns: $this->columns,
            from: $this->from,
            joins: $this->joins,
            where: $where,
            group: $this->group,
            having: $this->having,
            quantifier: $this->quantifier,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }
}
