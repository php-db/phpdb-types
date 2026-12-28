<?php

declare(strict_types=1);

namespace PhpDb\Sql\Exception;

use InvalidArgumentException as BaseInvalidArgumentException;
use PhpDb\Sql\Type\IntervalQualifier;

use function sprintf;

/**
 * @api
 * @mago-expect lint:too-many-methods
 */
final class InvalidArgumentException extends BaseInvalidArgumentException implements InvalidArgumentExceptionInterface
{
    public static function forEmptyCharacterSet(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'Character set name must not be empty.',
        );
    }

    public static function forEmptyCollation(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'Collation name must not be empty.',
        );
    }

    public static function forEmptyIdentifier(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: 'Identifier name must not be empty.',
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

    public static function forEmptyTable(): InvalidArgumentExceptionInterface
    {
        return new self(
            message: '$table must be a valid table name or null, empty string given',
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

    public static function forNegativeTypePrecision(string $type, int $precision): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s precision must not be negative; %d given.', $type, $precision),
        );
    }

    public static function forNonPositiveTypePrecision(string $type, int $precision): InvalidArgumentExceptionInterface
    {
        return new self(
            message: sprintf('%s precision must be greater than zero; %d given.', $type, $precision),
        );
    }
}
