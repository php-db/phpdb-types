<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Fixed-length bit string: SQL `BIT[(n)]`, length in bits. The SQL-92 default length is 1.
 *
 * @api
 */
class Bit implements TypeInterface
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'BIT',
                    length: $length,
                );
            }

            $this->length = $length;
        }
    }

    public function __construct(int $length = 1)
    {
        $this->length = $length;
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
