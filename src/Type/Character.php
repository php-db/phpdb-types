<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Fixed-length character string: SQL `CHARACTER[(n)] [CHARACTER SET name]`. The SQL-92 default
 * length is 1.
 *
 * @api
 */
readonly class Character implements TypeInterface
{
    public function __construct(
        private int $length = 1,
        private ?string $characterSet = null,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('CHARACTER', $length);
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
