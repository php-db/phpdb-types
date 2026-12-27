<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Type\Varchar;

/**
 * Test fixture proving a driver subclass can override the length hook with its own limit.
 */
final class VarcharWithMaxLength extends Varchar
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'CHARACTER VARYING',
                    length: $length,
                );
            }

            if (10 < $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'VARCHAR',
                    length: $length,
                );
            }

            $this->length = $length;
        }
    }
}
