<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

use function preg_match;

/**
 * An `INTERVAL '...' QUALIFIER[(precision)]` literal from trusted SQL text.
 *
 * @api
 */
final readonly class IntervalLiteral implements ExpressionInterface
{
    private const string QUALIFIER_PATTERN = '/^(?:YEAR|MONTH|DAY|HOUR|MINUTE|SECOND)(?: TO (?:YEAR|MONTH|DAY|HOUR|MINUTE|SECOND))?$/';

    private function __construct(
        private string $value,
        private string $qualifier,
        private ?int $precision,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(string $value, string $qualifier, ?int $precision = null): self
    {
        if (1 !== preg_match(self::QUALIFIER_PATTERN, $qualifier)) {
            throw InvalidArgumentException::forInvalidIntervalQualifier($qualifier);
        }

        if (null !== $precision && $precision < 0) {
            throw InvalidArgumentException::forInvalidIntervalPrecision($precision);
        }

        return new self($value, $qualifier, $precision);
    }

    public function getPrecision(): ?int
    {
        return $this->precision;
    }

    public function getQualifier(): string
    {
        return $this->qualifier;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
