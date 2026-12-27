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
class BitVarying implements TypeInterface
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'BIT VARYING',
                    length: $length,
                );
            }

            $this->length = $length;
        }
    }

    public function __construct(int $length)
    {
        $this->length = $length;
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
