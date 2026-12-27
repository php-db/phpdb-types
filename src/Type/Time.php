<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Time without time zone: SQL `TIME[(p)]`, with optional fractional seconds precision.
 *
 * @api
 */
final readonly class Time implements TypeInterface
{
    public function __construct(
        private ?int $precision = null,
    ) {
        if (null !== $precision && 0 > $precision) {
            throw InvalidArgumentException::forNegativeTypePrecision('TIME', $precision);
        }
    }

    public function getPrecision(): ?int
    {
        return $this->precision;
    }
}
