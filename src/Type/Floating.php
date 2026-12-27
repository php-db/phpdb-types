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
class Floating implements TypeInterface
{
    public protected(set) ?int $precision {
        set(?int $precision) {
            if (null !== $precision && 1 > $precision) {
                throw InvalidArgumentException::forNonPositiveTypePrecision(
                    type: 'FLOAT',
                    precision: $precision,
                );
            }

            $this->precision = $precision;
        }
    }

    public function __construct(?int $precision = null)
    {
        $this->precision = $precision;
    }

    public function getPrecision(): ?int
    {
        return $this->precision;
    }
}
