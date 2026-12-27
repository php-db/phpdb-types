<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Character large object: SQL `CHARACTER LARGE OBJECT` / `CLOB`, with optional length in
 * characters.
 *
 * @api
 */
final readonly class CharacterLargeObject implements TypeInterface
{
    public function __construct(
        private ?int $length = null,
    ) {
        if (null !== $length && 1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('CHARACTER LARGE OBJECT', $length);
        }
    }

    public function getLength(): ?int
    {
        return $this->length;
    }
}
