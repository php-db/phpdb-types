<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Variable-length bit string: SQL `BIT VARYING(n)`, maximum length in bits.
 *
 * @api
 */
readonly class BitVarying implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('BIT VARYING', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
