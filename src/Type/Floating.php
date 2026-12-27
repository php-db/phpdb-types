<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Approximate numeric with optional binary precision: SQL `FLOAT(p)` / `FLOAT`.
 *
 * @api
 */
final readonly class Floating implements TypeInterface
{
    public function __construct(
        private ?int $precision = null,
    ) {
        if (null !== $precision && 1 > $precision) {
            throw InvalidArgumentException::forNonPositiveTypePrecision('FLOAT', $precision);
        }
    }

    public function getPrecision(): ?int
    {
        return $this->precision;
    }
}
