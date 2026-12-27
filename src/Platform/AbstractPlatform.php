<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Override;
use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\LiteralInterface as ArgumentLiteralInterface;
use PhpDb\Sql\Argument\Placeholder;
use PhpDb\Sql\Argument\QualifiedIdentifier;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Combine;
use PhpDb\Sql\CompiledStatement;
use PhpDb\Sql\CompiledStatementInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Expression;
use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\FetchFirst;
use PhpDb\Sql\Literal as RawLiteral;
use PhpDb\Sql\Literal\TypedLiteral;
use PhpDb\Sql\Offset;
use PhpDb\Sql\Predicate\Between;
use PhpDb\Sql\Predicate\Exists;
use PhpDb\Sql\Predicate\In;
use PhpDb\Sql\Predicate\IsNotNull;
use PhpDb\Sql\Predicate\IsNull;
use PhpDb\Sql\Predicate\Like;
use PhpDb\Sql\Predicate\NotBetween;
use PhpDb\Sql\Predicate\NotIn;
use PhpDb\Sql\Predicate\NotLike;
use PhpDb\Sql\Predicate\Operator;
use PhpDb\Sql\Predicate\PredicateInterface;
use PhpDb\Sql\Predicate\PredicateSet;
use PhpDb\Sql\SelectInterface;
use PhpDb\Sql\SqlInterface;
use PhpDb\Sql\TableIdentifierInterface;
use PhpDb\Sql\Wildcard;
use SortDirection;

use function implode;
use function is_int;
use function is_string;
use function preg_match;
use function str_replace;

/**
 * Structural SQL renderer. The SQL:2023 Common Profile is the mandatory baseline; constructs
 * outside the profile are emitted in standard form and checked against platform capabilities. It
 * has no concrete `Type\*` knowledge and renders no type names or typed literals; those hooks are
 * implemented by the concrete `Platform` and driver platforms.
 *
 * There is deliberately no value-quoting method. Runtime values are emitted as platform
 * placeholders and collected in the compile context. Protected process methods take concrete AST
 * node classes because node dispatch is an internal detail of the renderer; public contracts use
 * interfaces.
 *
 * @api
 * @mago-expect lint:cyclomatic-complexity, lint:kan-defect, lint:too-many-methods
 */
abstract class AbstractPlatform implements PlatformInterface
{
    #[Override]
    public function compile(SqlInterface $sqlObject): CompiledStatementInterface
    {
        $context = $this->createCompileContext();
        $sql     = $this->process($sqlObject, $context);

        return new CompiledStatement($sql, $context->parameterContainer());
    }

    abstract protected function processArgumentLiteral(ArgumentLiteralInterface $literal): string;

    abstract protected function processTypedLiteral(TypedLiteral $literal): string;

    protected function createCompileContext(): CompileContextInterface
    {
        return new CompileContext(
            maxParameters: $this->getCapabilities()->maxParameters(),
            placeholderFormatter: $this->formatPlaceholder(...),
        );
    }

    /**
     * Placeholder token for the one-based slot position. The standard default is `?`; PostgreSQL
     * overrides this to `$1`, `$2`, and so on.
     */
    protected function formatPlaceholder(int $_position): string
    {
        return '?';
    }

    /**
     * Dispatches a node to its single-node renderer.
     */
    protected function process(SqlInterface $node, CompileContextInterface $context): string
    {
        if ($node instanceof SelectInterface) {
            return $this->processSelect($node, $context);
        }

        if ($node instanceof Combine) {
            return $this->processCombine($node, $context);
        }

        if ($node instanceof PredicateInterface) {
            return $this->processPredicate($node, $context);
        }

        return $this->processExpressionNode($node, $context);
    }

    protected function processBetween(Between $predicate, CompileContextInterface $context): string
    {
        return "{$this->process($predicate->getLeft(), $context)} BETWEEN {$this->process(
     $predicate->getLow(),
     $context,
 )} AND {$this->process($predicate->getHigh(), $context)}";
    }

    protected function processCombine(Combine $combine, CompileContextInterface $context): string
    {
        $left       = $this->processSetOperand($combine->getLeft(), $context);
        $right      = $this->processSetOperand($combine->getRight(), $context);
        $operator   = $combine->getOperator()->value;
        $quantifier = $combine->getQuantifier();
        $modifier   = null === $quantifier ? '' : " {$quantifier->value}";

        return "{$left} {$operator}{$modifier} {$right}";
    }

    protected function processComparisonPredicate(
        PredicateInterface $predicate,
        CompileContextInterface $context,
    ): string {
        return match (true) {
            $predicate instanceof Operator   => $this->processOperator($predicate, $context),
            $predicate instanceof In         => $this->processIn($predicate, $context),
            $predicate instanceof NotIn      => $this->processNotIn($predicate, $context),
            $predicate instanceof Between    => $this->processBetween($predicate, $context),
            $predicate instanceof NotBetween => $this->processNotBetween($predicate, $context),
            $predicate instanceof Like       => $this->processLike($predicate, $context),
            $predicate instanceof NotLike    => $this->processNotLike($predicate, $context),
            default                          => throw InvalidArgumentException::forUnsupportedNode($predicate::class),
        };
    }

    protected function processExists(Exists $predicate, CompileContextInterface $context): string
    {
        return "EXISTS ({$this->process($predicate->getSubquery(), $context)})";
    }

    protected function processExpressionNode(SqlInterface $node, CompileContextInterface $context): string
    {
        return match (true) {
            $node instanceof Identifier               => $this->quoteIdentifier($node),
            $node instanceof QualifiedIdentifier      => $this->quoteIdentifierChain($node),
            $node instanceof TableIdentifierInterface => $this->processTableIdentifier($node),
            $node instanceof Wildcard                 => '*',
            $node instanceof Value                    => $context->placeholderFor($node),
            $node instanceof Placeholder              => $context->bindPlaceholder($node),
            $node instanceof ArgumentLiteralInterface => $this->processArgumentLiteral($node),
            default                                   => $this->processSqlTextOrClause($node),
        };
    }

    protected function processFetchFirst(FetchFirst $fetchFirst): string
    {
        $clause = "FETCH FIRST {$this->processLimitValue($fetchFirst->getCount())} ROWS";

        return $fetchFirst->withTies() ? "{$clause} WITH TIES" : "{$clause} ONLY";
    }

    protected function processIn(In $predicate, CompileContextInterface $context): string
    {
        return "{$this->process($predicate->getLeft(), $context)} IN ({$this->processList(
     $predicate->getValues(),
     $context,
 )})";
    }

    protected function processLike(Like $predicate, CompileContextInterface $context): string
    {
        $sql = "{$this->process($predicate->getLeft(), $context)} LIKE {$this->process(
     $predicate->getPattern(),
     $context,
 )}";
        $escape = $predicate->getEscape();

        return null === $escape ? $sql : "{$sql} ESCAPE {$this->process($escape, $context)}";
    }

    protected function processLimitValue(int|ArgumentLiteralInterface $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        $literal = $value->getValue();

        if (is_int($literal)) {
            return (string) $literal;
        }

        if (is_string($literal) && 1 === preg_match('/^[0-9]+$/', $literal)) {
            return $literal;
        }

        throw InvalidArgumentException::forInvalidLimitValue();
    }

    /**
     * @param list<ExpressionInterface> $expressions
     */
    protected function processList(array $expressions, CompileContextInterface $context): string
    {
        $parts = [];

        foreach ($expressions as $expression) {
            $parts[] = $this->process($expression, $context);
        }

        return implode(', ', $parts);
    }

    protected function processNotBetween(NotBetween $predicate, CompileContextInterface $context): string
    {
        return "{$this->process($predicate->getLeft(), $context)} NOT BETWEEN {$this->process(
     $predicate->getLow(),
     $context,
 )} AND {$this->process($predicate->getHigh(), $context)}";
    }

    protected function processNotIn(NotIn $predicate, CompileContextInterface $context): string
    {
        return "{$this->process($predicate->getLeft(), $context)} NOT IN ({$this->processList(
     $predicate->getValues(),
     $context,
 )})";
    }

    protected function processNotLike(NotLike $predicate, CompileContextInterface $context): string
    {
        $sql = "{$this->process($predicate->getLeft(), $context)} NOT LIKE {$this->process(
     $predicate->getPattern(),
     $context,
 )}";
        $escape = $predicate->getEscape();

        return null === $escape ? $sql : "{$sql} ESCAPE {$this->process($escape, $context)}";
    }

    protected function processOffset(Offset $offset): string
    {
        return "OFFSET {$this->processLimitValue($offset->getCount())} ROWS";
    }

    protected function processOperator(Operator $operator, CompileContextInterface $context): string
    {
        return "{$this->process($operator->getLeft(), $context)} {$operator->getOperator()} {$this->process(
     $operator->getRight(),
     $context,
 )}";
    }

    /**
     * @param list<array{expression: ExpressionInterface, direction: ?SortDirection}> $order
     */
    protected function processOrder(array $order, CompileContextInterface $context): string
    {
        $parts = [];

        foreach ($order as $entry) {
            $rendered  = $this->process($entry['expression'], $context);
            $direction = $entry['direction'];

            if (null !== $direction) {
                $rendered .= match ($direction) {
                    SortDirection::Ascending  => ' ASC',
                    SortDirection::Descending => ' DESC',
                };
            }

            $parts[] = $rendered;
        }

        return implode(', ', $parts);
    }

    protected function processPredicate(PredicateInterface $predicate, CompileContextInterface $context): string
    {
        return match (true) {
            $predicate instanceof IsNull       => "{$this->process($predicate->getLeft(), $context)} IS NULL",
            $predicate instanceof IsNotNull    => "{$this->process($predicate->getLeft(), $context)} IS NOT NULL",
            $predicate instanceof Exists       => $this->processExists($predicate, $context),
            $predicate instanceof PredicateSet => $this->processPredicateSet($predicate, $context),
            default                            => $this->processComparisonPredicate($predicate, $context),
        };
    }

    protected function processPredicateSet(PredicateSet $set, CompileContextInterface $context): string
    {
        $parts = [];

        foreach ($set->getPredicates() as $predicate) {
            $rendered = $this->process($predicate, $context);
            $parts[]  = $predicate instanceof PredicateSet ? "({$rendered})" : $rendered;
        }

        return implode(" {$set->getCombinator()} ", $parts);
    }

    protected function processSelect(SelectInterface $select, CompileContextInterface $context): string
    {
        $columns = [];

        foreach ($select->getColumns() as $column) {
            $rendered = $this->process($column['expression'], $context);

            if (null !== $column['alias']) {
                $rendered .= " AS {$this->quoteIdentifierName($column['alias'])}";
            }

            $columns[] = $rendered;
        }

        $columnsSql = [] === $select->getColumns() ? '*' : implode(', ', $columns);
        $quantifier = $select->getQuantifier();
        $sql        = null === $quantifier
            ? "SELECT {$columnsSql}"
            : "SELECT {$quantifier->value} {$columnsSql}";

        $from = $select->getFrom();
        if (null !== $from) {
            $sql .= " FROM {$this->process($from, $context)}";
        }

        foreach ($select->getJoins() as $join) {
            $sql .= " {$join['type']->value} {$this->process($join['table'], $context)}";

            if (null !== $join['on']) {
                $sql .= " ON {$this->process($join['on'], $context)}";
            }
        }

        $where = $select->getWhere();
        if (null !== $where) {
            $sql .= " WHERE {$this->process($where, $context)}";
        }

        if ([] !== $select->getGroup()) {
            $group = $this->processList($select->getGroup(), $context);
            $sql   .= " GROUP BY {$group}";
        }

        $having = $select->getHaving();
        if (null !== $having) {
            $sql .= " HAVING {$this->process($having, $context)}";
        }

        if ([] !== $select->getOrder()) {
            $sql .= " ORDER BY {$this->processOrder($select->getOrder(), $context)}";
        }

        $offset = $select->getOffset();
        if (null !== $offset) {
            $sql .= " {$this->process($offset, $context)}";
        }

        $fetchFirst = $select->getFetchFirst();
        if (null !== $fetchFirst) {
            $sql .= " {$this->process($fetchFirst, $context)}";
        }

        return $sql;
    }

    protected function processSetOperand(SelectInterface|Combine $operand, CompileContextInterface $context): string
    {
        $sql = $this->process($operand, $context);

        return $operand instanceof Combine ? "({$sql})" : $sql;
    }

    protected function processSqlTextOrClause(SqlInterface $node): string
    {
        return match (true) {
            $node instanceof Expression   => $node->getSql(),
            $node instanceof RawLiteral   => $node->getSql(),
            $node instanceof TypedLiteral => $this->processTypedLiteral($node),
            $node instanceof FetchFirst   => $this->processFetchFirst($node),
            $node instanceof Offset       => $this->processOffset($node),
            default                       => throw InvalidArgumentException::forUnsupportedNode($node::class),
        };
    }

    protected function processTableIdentifier(TableIdentifierInterface $identifier): string
    {
        $schema = $identifier->getSchema();
        $table  = $this->quoteIdentifierName($identifier->getTable());

        if (null === $schema) {
            return $table;
        }

        return "{$this->quoteIdentifierName($schema)}.{$table}";
    }

    protected function quoteIdentifier(Identifier $identifier): string
    {
        return $this->quoteIdentifierName($identifier->getName());
    }

    protected function quoteIdentifierChain(QualifiedIdentifier $identifier): string
    {
        $parts = [];

        foreach ($identifier->getParts() as $part) {
            $parts[] = $this->quoteIdentifier($part);
        }

        return implode('.', $parts);
    }

    protected function quoteIdentifierName(string $name): string
    {
        return (
            '"'
                . str_replace(
                    search: '"',
                    replace: '""',
                    subject: $name,
                )
                . '"'
        );
    }

    protected function quoteStringValue(string $value): string
    {
        return (
            "'"
                . str_replace(
                    search: "'",
                    replace: "''",
                    subject: $value,
                )
                . "'"
        );
    }
}
