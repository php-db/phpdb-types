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
class Character implements TypeInterface
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'CHARACTER',
                    length: $length,
                );
            }

            $this->length = $length;
        }
    }

    public protected(set) ?string $characterSet;

    public function __construct(int $length = 1, ?string $characterSet = null)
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
