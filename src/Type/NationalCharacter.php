<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Fixed-length national character string: SQL `NATIONAL CHARACTER(n)` / `NCHAR(n)`.
 *
 * @api
 */
final readonly class NationalCharacter implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('NATIONAL CHARACTER', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
