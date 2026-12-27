<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Binary large object: SQL `BINARY LARGE OBJECT` / `BLOB`, with optional length in octets.
 *
 * @api
 */
final readonly class BinaryLargeObject implements TypeInterface
{
    public function __construct(
        private ?int $length = null,
    ) {
        if (null !== $length && 1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('BINARY LARGE OBJECT', $length);
        }
    }

    public function getLength(): ?int
    {
        return $this->length;
    }
}
