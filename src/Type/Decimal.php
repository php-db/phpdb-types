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
final readonly class Decimal implements TypeInterface
{
    public function __construct(
        private int $digits,
        private int $scale = 0,
    ) {
        if (1 > $digits) {
            throw InvalidArgumentException::forNonPositiveTypePrecision('DECIMAL', $digits);
        }

        if (0 > $scale || $digits < $scale) {
            throw InvalidArgumentException::forInvalidDecimalScale($digits, $scale);
        }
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
