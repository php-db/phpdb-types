<?php

declare(strict_types=1);

namespace PhpDb\Sql\Exception;

use InvalidArgumentException as BaseInvalidArgumentException;
use PhpDb\Sql\SourceSpan;
use PhpDb\Sql\Type\IntervalQualifier;

use function sprintf;

/**
 * @api
 * @mago-expect lint:too-many-methods
 */
final class InvalidArgumentException extends BaseInvalidArgumentException implements InvalidArgumentExceptionInterface
{
    public static function forEmptyIdentifier(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'Identifier name must not be empty.',
        );
    }

    public static function forEmptyPredicateSet(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'A predicate set or IN list requires at least one entry.',
        );
    }

    public static function forEmptyPrefix(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: '$prefix must be a valid table prefix or null, empty string given',
        );
    }

    public static function forEmptySchema(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: '$schema must be a valid schema name or null, empty string given',
        );
    }

    public static function forEmptySeparator(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: '$separator must be a valid table separator, empty string given',
        );
    }

    public static function forEmptySqlFragment(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'Trusted SQL fragment must not be empty.',
        );
    }

    public static function forEmptyTable(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: '$table must be a valid table name or null, empty string given',
        );
    }

    public static function forExtraBinding(string $binding): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Binding "%s" does not match any placeholder.', $binding),
        );
    }

    public static function forInvalidDecimalScale(
        int $digits,
        int $scale,
        string $type = 'DECIMAL',
    ): InvalidArgumentExceptionInterface {
        return new self(
            message: sprintf(
                '%s scale must be between 0 and the digits precision (%d); %d given.',
                $type,
                $digits,
                $scale,
            ),
        );
    }

    public static function forInvalidIdentifierPartCount(int $count): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Qualified identifier requires two or three parts; %d given.', $count),
        );
    }

    public static function forInvalidIntervalFractionalPrecision(
        IntervalQualifier $qualifier,
    ): InvalidArgumentExceptionInterface {
        return new self(
            message: sprintf(
                'Interval qualifier "%s" does not accept a fractional seconds precision.',
                $qualifier->value,
            ),
        );
    }

    public static function forInvalidIntervalLeadingPrecision(
        IntervalQualifier $qualifier,
    ): InvalidArgumentExceptionInterface {
        return new self(
            message: sprintf(
                'Interval qualifier "%s" does not accept a leading precision.',
                $qualifier->value,
            ),
        );
    }

    public static function forInvalidLimitValue(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'A limit or offset literal must be a non-negative integer value.',
        );
    }

    public static function forInvalidLiteralType(string $typeClass): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Type "%s" cannot be rendered as a typed literal.', $typeClass),
        );
    }

    public static function forInvalidLiteralValue(string $expected, string $given): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Literal value must be %s; %s given.', $expected, $given),
        );
    }

    public static function forInvalidMaxParameters(int $maxParameters): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Maximum parameter count must be positive; %d given.', $maxParameters),
        );
    }

    public static function forInvalidOperator(string $operator): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Operator "%s" is not a supported comparison operator.', $operator),
        );
    }

    public static function forInvalidOrderEntry(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'Order entries must be expression nodes or identifier strings mapped to a SortDirection case.',
        );
    }

    public static function forInvalidPlaceholderName(string $name): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Placeholder name "%s" must match [A-Za-z_][A-Za-z0-9_]*.', $name),
        );
    }

    public static function forInvalidPlaceholderOrdinal(int $ordinal): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Placeholder ordinal must not be negative; %d given.', $ordinal),
        );
    }

    public static function forInvalidPlacement(
        string $position,
        string $nodeClass,
        ?SourceSpan $span = null,
    ): InvalidArgumentExceptionInterface {
        $message = sprintf('Node "%s" is not allowed in "%s" position.', $nodeClass, $position);

        if ($span instanceof SourceSpan) {
            $message .= sprintf(
                ' At line %d, column %d.',
                $span->getStartLine(),
                $span->getStartColumn(),
            );
        }

        return new self(
            message: $message,
        );
    }

    public static function forInvalidSchemaConfigKey(string $key): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Schema configuration key "%s" is not supported.', $key),
        );
    }

    public static function forInvalidSchemaConfigValue(
        string $key,
        string $expected,
    ): InvalidArgumentExceptionInterface {
        return new self(
            message: sprintf('Schema configuration key "%s" must be %s.', $key, $expected),
        );
    }

    public static function forInvalidSchemaEnumValue(string $given): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Schema enum case value must be a non-empty string; %s given.', $given),
        );
    }

    public static function forInvalidServerVersion(string $version): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Invalid server version "%s"; expected major.minor.patch.', $version),
        );
    }

    public static function forInvalidSourceSpan(
        int $startLine,
        int $startColumn,
        int $endLine,
        int $endColumn,
    ): self {
        return new self(
            message: sprintf(
                'Invalid source span from line %d, column %d to line %d, column %d.',
                $startLine,
                $startColumn,
                $endLine,
                $endColumn,
            ),
        );
    }

    public static function forInvalidTypeLength(string $type, int $length): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s length must be greater than zero; %d given.', $type, $length),
        );
    }

    public static function forInvalidValidatedNumeric(string $digits): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Validated numeric value "%s" must match /^[+-]?[0-9]+(\\.[0-9]+)?$/.', $digits),
        );
    }

    public static function forMissingBinding(string $placeholder): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('No value is bound to placeholder "%s".', $placeholder),
        );
    }

    public static function forMissingJoinCondition(string $joinType): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s requires an ON condition.', $joinType),
        );
    }

    public static function forNegativeOffset(int $offset): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Offset must not be negative; %d given.', $offset),
        );
    }

    public static function forNegativeTypePrecision(string $type, int $precision): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s precision must not be negative; %d given.', $type, $precision),
        );
    }

    public static function forNonPositiveLimit(string $method, int $value): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s expects an integer greater than zero; %d given.', $method, $value),
        );
    }

    public static function forNonPositiveTypePrecision(string $type, int $precision): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s precision must be greater than zero; %d given.', $type, $precision),
        );
    }

    public static function forParameterLimitExceeded(int $count, int $maxParameters): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf(
                'Parameter count (%d) exceeds the platform maximum of %d.',
                $count,
                $maxParameters,
            ),
        );
    }

    public static function forPlaceholderCountMismatch(int $emitted, int $collected): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf(
                'Emitted placeholder count (%d) does not match collected parameter count (%d).',
                $emitted,
                $collected,
            ),
        );
    }

    public static function forUnexpectedJoinCondition(string $joinType): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s does not accept an ON condition.', $joinType),
        );
    }

    public static function forUnsupportedColumnValue(string $type): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf(
                'Column of type "%s" is not supported; use an expression node or an identifier string.',
                $type,
            ),
        );
    }

    public static function forUnsupportedGroupValue(string $type): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf(
                'GROUP BY entry of type "%s" is not supported; use an expression node or an identifier string.',
                $type,
            ),
        );
    }

    public static function forUnsupportedNode(string $nodeClass): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('Node "%s" is not supported by this platform.', $nodeClass),
        );
    }

    public static function forUnsupportedPredicateValue(string $type): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf(
                'Predicate operand of type "%s" is not supported; use an expression node or a runtime scalar.',
                $type,
            ),
        );
    }
}
