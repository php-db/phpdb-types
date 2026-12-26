<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Override;
use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\LiteralInterface as ArgumentLiteralInterface;
use PhpDb\Sql\Argument\Placeholder;
use PhpDb\Sql\Argument\QualifiedIdentifier;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\CompiledStatement;
use PhpDb\Sql\CompiledStatementInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Expression;
use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\FetchFirst;
use PhpDb\Sql\Literal as RawLiteral;
use PhpDb\Sql\Literal\BinaryLiteral;
use PhpDb\Sql\Literal\BooleanLiteral;
use PhpDb\Sql\Literal\DateLiteral;
use PhpDb\Sql\Literal\IntervalLiteral;
use PhpDb\Sql\Literal\NationalStringLiteral;
use PhpDb\Sql\Literal\NullLiteral;
use PhpDb\Sql\Literal\NumericLiteral;
use PhpDb\Sql\Literal\StringLiteral;
use PhpDb\Sql\Literal\TimeLiteral;
use PhpDb\Sql\Literal\TimestampLiteral;
use PhpDb\Sql\Literal\UnicodeStringLiteral;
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
use function sprintf;
use function str_replace;

/**
 * Standard SQL renderer. SQL-92 core is the mandatory baseline; later-edition constructs are
 * emitted in standard form. Driver platforms subclass this class and override only token-level
 * differences: identifier quoting, placeholder format, operator spelling, and function or type
 * names.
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
        return match (true) {
            $node instanceof SelectInterface          => $this->processSelect($node, $context),
            $node instanceof Identifier               => $this->quoteIdentifier($node),
            $node instanceof QualifiedIdentifier      => $this->quoteIdentifierChain($node),
            $node instanceof TableIdentifierInterface => $this->processTableIdentifier($node),
            $node instanceof Wildcard                 => '*',
            $node instanceof Value                    => $context->placeholderFor($node),
            $node instanceof Placeholder              => $context->bindPlaceholder($node),
            $node instanceof ArgumentLiteralInterface => $this->processArgumentLiteral($node),
            $node instanceof Expression               => $node->getSql(),
            $node instanceof RawLiteral               => $node->getSql(),
            $node instanceof StringLiteral            => $this->processStringLiteral($node),
            $node instanceof NationalStringLiteral    => $this->processNationalStringLiteral($node),
            $node instanceof UnicodeStringLiteral     => $this->processUnicodeStringLiteral($node),
            $node instanceof NumericLiteral           => $node->getDigits(),
            $node instanceof BooleanLiteral           => $node->getValue() ? 'TRUE' : 'FALSE',
            $node instanceof NullLiteral              => 'NULL',
            $node instanceof DateLiteral              => $this->processTypedLiteral('DATE', $node->getValue()),
            $node instanceof TimeLiteral              => $this->processTypedLiteral('TIME', $node->getValue()),
            $node instanceof TimestampLiteral         => $this->processTypedLiteral('TIMESTAMP', $node->getValue()),
            $node instanceof IntervalLiteral          => $this->processIntervalLiteral($node),
            $node instanceof BinaryLiteral            => "X'{$node->getHexDigits()}'",
            $node instanceof Operator                 => $this->processOperator($node, $context),
            $node instanceof In                       => $this->processIn($node, $context),
            $node instanceof NotIn                    => $this->processNotIn($node, $context),
            $node instanceof Between                  => $this->processBetween($node, $context),
            $node instanceof NotBetween               => $this->processNotBetween($node, $context),
            $node instanceof Like                     => $this->processLike($node, $context),
            $node instanceof NotLike                  => $this->processNotLike($node, $context),
            $node instanceof IsNull                   => "{$this->process($node->getLeft(), $context)} IS NULL",
            $node instanceof IsNotNull                => "{$this->process($node->getLeft(), $context)} IS NOT NULL",
            $node instanceof Exists                   => $this->processExists($node, $context),
            $node instanceof PredicateSet             => $this->processPredicateSet($node, $context),
            $node instanceof FetchFirst               => $this->processFetchFirst($node),
            $node instanceof Offset                   => $this->processOffset($node),
            default => throw InvalidArgumentException::forUnsupportedNode($node::class),
        };
    }

    protected function processArgumentLiteral(ArgumentLiteralInterface $literal): string
    {
        $value = $literal->getValue();

        return match (true) {
            null === $value   => 'NULL',
            is_string($value) => $value,
            true === $value   => 'TRUE',
            false === $value  => 'FALSE',
            default           => (string) $value,
        };
    }

    protected function processBetween(Between $predicate, CompileContextInterface $context): string
    {
        return "{$this->process($predicate->getLeft(), $context)} BETWEEN {$this->process(
     $predicate->getLow(),
     $context,
 )} AND {$this->process($predicate->getHigh(), $context)}";
    }

    protected function processExists(Exists $predicate, CompileContextInterface $context): string
    {
        return "EXISTS ({$this->process($predicate->getSubquery(), $context)})";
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

    protected function processIntervalLiteral(IntervalLiteral $literal): string
    {
        $sql       = "{$this->processTypedLiteral('INTERVAL', $literal->getValue())} {$literal->getQualifier()}";
        $precision = $literal->getPrecision();

        return null === $precision ? $sql : sprintf('%s(%d)', $sql, $precision);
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

    protected function processNationalStringLiteral(NationalStringLiteral $literal): string
    {
        return "N{$this->quoteStringValue($literal->getValue())}";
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

        $sql = [] === $select->getColumns() ? 'SELECT *' : 'SELECT ' . implode(', ', $columns);

        $from = $select->getFrom();
        if (null !== $from) {
            $sql .= " FROM {$this->process($from, $context)}";
        }

        $where = $select->getWhere();
        if (null !== $where) {
            $sql .= " WHERE {$this->process($where, $context)}";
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

    protected function processStringLiteral(StringLiteral $literal): string
    {
        return $this->quoteStringValue($literal->getValue());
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

    protected function processTypedLiteral(string $keyword, string $value): string
    {
        return "{$keyword} {$this->quoteStringValue($value)}";
    }

    protected function processUnicodeStringLiteral(UnicodeStringLiteral $literal): string
    {
        return "U&{$this->quoteStringValue($literal->getValue())}";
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
