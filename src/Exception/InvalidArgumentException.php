<?php

declare(strict_types=1);

namespace PhpDb\Sql\Exception;

use InvalidArgumentException as BaseInvalidArgumentException;
use PhpDb\Sql\SourceSpan;

use function sprintf;

/**
 * @api
 * @mago-expect lint:too-many-methods
 */
final class InvalidArgumentException extends BaseInvalidArgumentException implements ExceptionInterface
{
    public static function forEmptyIdentifier(): self
    {
        return new self('Identifier name must not be empty.');
    }

    public static function forEmptyPredicateSet(): self
    {
        return new self('A predicate set or IN list requires at least one entry.');
    }

    public static function forEmptyPrefix(): self
    {
        return new self('$prefix must be a valid table prefix or null, empty string given');
    }

    public static function forEmptySchema(): self
    {
        return new self('$schema must be a valid schema name or null, empty string given');
    }

    public static function forEmptySeparator(): self
    {
        return new self('$separator must be a valid table separator, empty string given');
    }

    public static function forEmptySqlFragment(): self
    {
        return new self('Trusted SQL fragment must not be empty.');
    }

    public static function forEmptyTable(): self
    {
        return new self('$table must be a valid table name or null, empty string given');
    }

    public static function forExtraBinding(string $binding): self
    {
        return new self(sprintf('Binding "%s" does not match any placeholder.', $binding));
    }

    public static function forInvalidBinaryLiteral(string $value): self
    {
        return new self(sprintf('Binary literal value "%s" must be an even-length run of hexadecimal digits.', $value));
    }

    public static function forInvalidIdentifierPartCount(int $count): self
    {
        return new self(sprintf('Qualified identifier requires two or three parts; %d given.', $count));
    }

    public static function forInvalidIntervalPrecision(int $precision): self
    {
        return new self(sprintf('Interval precision must not be negative; %d given.', $precision));
    }

    public static function forInvalidIntervalQualifier(string $qualifier): self
    {
        return new self(sprintf('Interval qualifier "%s" is not a valid SQL interval qualifier.', $qualifier));
    }

    public static function forInvalidLimitValue(): self
    {
        return new self('A limit or offset literal must be a non-negative integer value.');
    }

    public static function forInvalidMaxParameters(int $maxParameters): self
    {
        return new self(sprintf('Maximum parameter count must be positive; %d given.', $maxParameters));
    }

    public static function forInvalidNumericLiteral(string $value): self
    {
        return new self(sprintf('Numeric literal value "%s" is not a valid SQL numeric literal.', $value));
    }

    public static function forInvalidOperator(string $operator): self
    {
        return new self(sprintf('Operator "%s" is not a supported comparison operator.', $operator));
    }

    public static function forInvalidOrderEntry(): self
    {
        return new self('Order entries must be expression nodes or identifier strings mapped to a SortDirection case.');
    }

    public static function forInvalidPlaceholderName(string $name): self
    {
        return new self(sprintf('Placeholder name "%s" must match [A-Za-z_][A-Za-z0-9_]*.', $name));
    }

    public static function forInvalidPlaceholderOrdinal(int $ordinal): self
    {
        return new self(sprintf('Placeholder ordinal must not be negative; %d given.', $ordinal));
    }

    public static function forInvalidPlacement(string $position, string $nodeClass, ?SourceSpan $span = null): self
    {
        $message = sprintf('Node "%s" is not allowed in "%s" position.', $nodeClass, $position);

        if ($span instanceof SourceSpan) {
            $message .= sprintf(
                ' At line %d, column %d.',
                $span->startLine,
                $span->startColumn,
            );
        }

        return new self($message);
    }

    public static function forInvalidServerVersion(string $version): self
    {
        return new self(sprintf('Invalid server version "%s"; expected major.minor.patch.', $version));
    }

    public static function forInvalidSourceSpan(
        int $startLine,
        int $startColumn,
        int $endLine,
        int $endColumn,
    ): self {
        return new self(sprintf(
            'Invalid source span from line %d, column %d to line %d, column %d.',
            $startLine,
            $startColumn,
            $endLine,
            $endColumn,
        ));
    }

    public static function forInvalidValidatedNumeric(string $digits): self
    {
        return new self(sprintf('Validated numeric value "%s" must match /^[+-]?[0-9]+(\\.[0-9]+)?$/.', $digits));
    }

    public static function forMissingBinding(string $placeholder): self
    {
        return new self(sprintf('No value is bound to placeholder "%s".', $placeholder));
    }

    public static function forNegativeOffset(int $offset): self
    {
        return new self(sprintf('Offset must not be negative; %d given.', $offset));
    }

    public static function forNonPositiveLimit(string $method, int $value): self
    {
        return new self(sprintf('%s expects an integer greater than zero; %d given.', $method, $value));
    }

    public static function forParameterLimitExceeded(int $count, int $maxParameters): self
    {
        return new self(sprintf(
            'Parameter count (%d) exceeds the platform maximum of %d.',
            $count,
            $maxParameters,
        ));
    }

    public static function forPlaceholderCountMismatch(int $emitted, int $collected): self
    {
        return new self(sprintf(
            'Emitted placeholder count (%d) does not match collected parameter count (%d).',
            $emitted,
            $collected,
        ));
    }

    public static function forUnsupportedColumnValue(string $type): self
    {
        return new self(sprintf(
            'Column of type "%s" is not supported; use an expression node or an identifier string.',
            $type,
        ));
    }

    public static function forUnsupportedNode(string $nodeClass): self
    {
        return new self(sprintf('Node "%s" is not supported by this platform.', $nodeClass));
    }

    public static function forUnsupportedPredicateValue(string $type): self
    {
        return new self(sprintf(
            'Predicate operand of type "%s" is not supported; use an expression node or a runtime scalar.',
            $type,
        ));
    }
}
