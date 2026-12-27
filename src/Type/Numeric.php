<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Exact numeric with declared digits precision and scale: SQL `NUMERIC(p, s)`.
 *
 * @api
 */
readonly class Numeric implements TypeInterface
{
    public function __construct(
        private int $digits,
        private int $scale = 0,
    ) {
        if (1 > $digits) {
            throw InvalidArgumentException::forNonPositiveTypePrecision('NUMERIC', $digits);
        }

        if (0 > $scale || $digits < $scale) {
            throw InvalidArgumentException::forInvalidDecimalScale($digits, $scale, 'NUMERIC');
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
