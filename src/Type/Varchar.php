<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Variable-length character string: SQL `CHARACTER VARYING(n) [CHARACTER SET name]` /
 * `VARCHAR(n)`.
 *
 * @api
 */
readonly class Varchar implements TypeInterface
{
    public function __construct(
        private int $length,
        private ?string $characterSet = null,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('CHARACTER VARYING', $length);
        }
    }

    public function getCharacterSet(): ?string
    {
        return $this->characterSet;
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
