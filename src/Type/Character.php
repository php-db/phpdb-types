<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Fixed-length character string: SQL `CHARACTER(n)`.
 *
 * @api
 */
final readonly class Character implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('CHARACTER', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
