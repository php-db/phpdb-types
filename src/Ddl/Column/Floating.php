<?php

declare(strict_types=1);

namespace PhpDb\Sql\Ddl\Column;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\Type\Floating as FloatingType;

/**
 * Approximate numeric column type: SQL `FLOAT(p)` / `FLOAT`.
 *
 * @api
 */
class Floating extends FloatingType implements PrecisionInterface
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
}
