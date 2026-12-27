<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Fixed-length binary string: SQL `BINARY(n)`, length in octets.
 *
 * @api
 */
final readonly class Binary implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('BINARY', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
