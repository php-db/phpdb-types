<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Variable-length national character string: SQL `NATIONAL CHARACTER VARYING(n)` /
 * `NCHAR VARYING(n)`.
 *
 * @api
 */
final readonly class NationalCharacterVarying implements TypeInterface
{
    public function __construct(
        private int $length,
    ) {
        if (1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('NATIONAL CHARACTER VARYING', $length);
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }
}
