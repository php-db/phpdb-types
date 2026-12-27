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
class Varchar implements TypeInterface
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'CHARACTER VARYING',
                    length: $length,
                );
            }

            $this->length = $length;
        }
    }

    public protected(set) ?string $characterSet;

    public function __construct(int $length, ?string $characterSet = null)
    {
        $this->length       = $length;
        $this->characterSet = $characterSet;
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
