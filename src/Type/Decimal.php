<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\ScaleInterface;
use PhpDb\Sql\TypeInterface;

/**
 * Exact numeric with declared digits precision and scale: SQL `DECIMAL(p, s)` / `NUMERIC(p, s)`.
 *
 * @api
 */
class Decimal implements PrecisionInterface, ScaleInterface, TypeInterface
{
    public protected(set) int $precision {
        set(int $precision) {
            if (1 > $precision) {
                throw InvalidArgumentException::forNonPositiveTypePrecision(
                    type: 'DECIMAL',
                    precision: $precision,
                );
            }

            $this->precision = $precision;
        }
    }

    public protected(set) int $scale {
        set(int $scale) {
            if (0 > $scale || $this->precision < $scale) {
                throw InvalidArgumentException::forInvalidDecimalScale(
                    digits: $this->precision,
                    scale: $scale,
                );
            }

            $this->scale = $scale;
        }
    }

    public function __construct(int $precision, int $scale = 0)
    {
        $this->precision = $precision;
        $this->scale     = $scale;
    }
}
