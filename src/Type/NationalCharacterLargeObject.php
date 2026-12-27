<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * National character large object: SQL `NATIONAL CHARACTER LARGE OBJECT` / `NCLOB`, with
 * optional length in characters.
 *
 * @api
 */
final readonly class NationalCharacterLargeObject implements TypeInterface
{
    public function __construct(
        private ?int $length = null,
    ) {
        if (null !== $length && 1 > $length) {
            throw InvalidArgumentException::forInvalidTypeLength('NATIONAL CHARACTER LARGE OBJECT', $length);
        }
    }

    public function getLength(): ?int
    {
        return $this->length;
    }
}
