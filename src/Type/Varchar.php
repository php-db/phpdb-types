<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Variable-length character string: SQL `CHARACTER VARYING(n)` / `VARCHAR(n)`.
 *
 * @api
 */
final readonly class Varchar implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('CHARACTER VARYING', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
