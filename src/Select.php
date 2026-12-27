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
 * Prototype scope: columns, from, where, order, limit, and offset. Joins, grouping, HAVING,
 * set operations, CTEs, quantifiers, and window clauses are planned and not yet implemented.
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
     * @param list<array{expression: ExpressionInterface, direction: ?SortDirection}> $order
     * @mago-expect lint:excessive-parameter-list
     */
    private function __construct(
        private array $columns = [],
        private ExpressionInterface|TableIdentifierInterface|null $from = null,
        private ?PredicateInterface $where = null,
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
                is_string($column)                     => new Identifier($column),
                $column instanceof ExpressionInterface => $column,
                default => throw InvalidArgumentException::forUnsupportedColumnValue(get_debug_type($column)),
            };

            $normalized[] = [
                'expression' => $expression,
                'alias'      => is_string($key) ? $key : null,
            ];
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
                    'expression' => new Identifier($key),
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
                    'expression' => new Identifier($value),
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
    private static function normalizeWhere(PredicateInterface|array $predicate): PredicateInterface
    {
        if ($predicate instanceof PredicateInterface) {
            return $predicate;
        }

        $predicates = [];

        foreach ($predicate as $key => $value) {
            if (is_int($key)) {
                if (! $value instanceof PredicateInterface) {
                    throw InvalidArgumentException::forUnsupportedPredicateValue(get_debug_type($value));
                }

                $predicates[] = $value;

                continue;
            }

            $predicates[] = self::predicateForValue(new Identifier($key), $value);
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
            return new IsNull($left);
        }

        if (is_array($value)) {
            return new In($left, self::valueNodes($value));
        }

        if ($value instanceof ExpressionInterface) {
            return new Operator($left, '=', $value);
        }

        if (is_scalar($value)) {
            return new Operator($left, '=', new Value($value));
        }

        throw InvalidArgumentException::forUnsupportedPredicateValue(get_debug_type($value));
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
            $nodes[] = new Value($value);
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
            columns: self::normalizeColumns($columns),
            from: $this->from,
            where: $this->where,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }

    #[Override]
    public function from(ExpressionInterface|TableIdentifierInterface|string $table): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: is_string($table) ? new Identifier($table) : $table,
            where: $this->where,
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
    public function getWhere(): ?PredicateInterface
    {
        return $this->where;
    }

    #[Override]
    public function limit(int|LiteralInterface $limit): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            where: $this->where,
            order: $this->order,
            fetchFirst: new FetchFirst($limit),
            offset: $this->offset,
        );
    }

    #[Override]
    public function offset(int|LiteralInterface $offset): SelectInterface
    {
        return new self(
            columns: $this->columns,
            from: $this->from,
            where: $this->where,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: new Offset($offset),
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
            where: $this->where,
            order: self::normalizeOrder($order),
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
        $normalized = self::normalizeWhere($predicate);
        $where      = null === $this->where ? $normalized : PredicateSet::and($this->where, $normalized);

        return new self(
            columns: $this->columns,
            from: $this->from,
            where: $where,
            order: $this->order,
            fetchFirst: $this->fetchFirst,
            offset: $this->offset,
        );
    }
}
