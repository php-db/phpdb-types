<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Timestamp with time zone: SQL `TIMESTAMP[(p)] WITH TIME ZONE`, with optional fractional seconds
 * precision.
 *
 * @api
 */
final readonly class TimestampWithTimeZone implements TypeInterface
{
    public function __construct(
        private ?int $precision = null,
    ) {
        if (null !== $precision && 0 > $precision) {
            throw InvalidArgumentException::forNegativeTypePrecision('TIMESTAMP WITH TIME ZONE', $precision);
        }
    }

    public function getPrecision(): ?int
    {
        return $this->precision;
    }
}
