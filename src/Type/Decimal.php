<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Exact numeric with declared digits precision and scale: SQL `DECIMAL(p, s)` / `NUMERIC(p, s)`.
 *
 * @api
 */
class Decimal implements TypeInterface
{
    public protected(set) int $digits {
        set(int $digits) {
            if (1 > $digits) {
                throw InvalidArgumentException::forNonPositiveTypePrecision(
                    type: 'DECIMAL',
                    precision: $digits,
                );
            }

            $this->digits = $digits;
        }
    }

    public protected(set) int $scale {
        set(int $scale) {
            if (0 > $scale || $this->digits < $scale) {
                throw InvalidArgumentException::forInvalidDecimalScale(
                    digits: $this->digits,
                    scale: $scale,
                );
            }

            $this->scale = $scale;
        }
    }

    public function __construct(int $digits, int $scale = 0)
    {
        $this->digits = $digits;
        $this->scale  = $scale;
    }

    public function getDigits(): int
    {
        return $this->digits;
    }

    public function getScale(): int
    {
        return $this->scale;
    }
}
