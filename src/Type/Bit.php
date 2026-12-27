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
readonly class Bit implements TypeInterface
{
    public function __construct(
        private int $length = 1,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('BIT', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
