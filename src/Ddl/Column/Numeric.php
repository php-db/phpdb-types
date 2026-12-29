<?php

declare(strict_types=1);

namespace PhpDb\Sql\Ddl\Column;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\ScaleInterface;
use PhpDb\Sql\Type\Numeric as NumericType;

/**
 * Exact numeric column type: SQL `NUMERIC(p, s)`.
 *
 * @api
 */
class Numeric extends NumericType implements PrecisionInterface, ScaleInterface
{
    public protected(set) int $precision {
        set(int $precision) {
            if (1 > $precision) {
                throw InvalidArgumentException::forNonPositiveTypePrecision(
                    type: 'NUMERIC',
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
                    type: 'NUMERIC',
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
