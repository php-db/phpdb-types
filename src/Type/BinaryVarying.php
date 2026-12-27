<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Variable-length binary string: SQL `BINARY VARYING(n)` / `VARBINARY(n)`, length in octets.
 *
 * @api
 */
final readonly class BinaryVarying implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('BINARY VARYING', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
