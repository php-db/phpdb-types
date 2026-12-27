<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Timestamp without time zone: SQL `TIMESTAMP[(p)]`, with optional fractional seconds precision.
 *
 * @api
 */
final readonly class Timestamp implements TypeInterface
{
    public function __construct(
        private ?int $precision = null,
    ) {
        if (null !== $precision && 0 > $precision) {
            throw InvalidArgumentException::forNegativeTypePrecision('TIMESTAMP', $precision);
        }
    }

    public function getPrecision(): ?int
    {
        return $this->precision;
    }
}
