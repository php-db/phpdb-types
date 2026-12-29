<?php

declare(strict_types=1);

namespace PhpDb\Sql\Ddl\Column;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\Type\Character as CharacterType;

use function trim;

/**
 * Fixed-length character column type: SQL `CHARACTER[(n)] [CHARACTER SET name]`.
 *
 * @api
 */
class Character extends CharacterType implements CharacterSetInterface, LengthInterface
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

    public protected(set) ?string $characterSet {
        set(?string $characterSet) {
            if (null !== $characterSet && '' === trim($characterSet)) {
                throw InvalidArgumentException::forEmptyCharacterSet();
            }

            $this->characterSet = $characterSet;
        }
    }

    public function __construct(int $length = 1, ?string $characterSet = null)
    {
        $this->length       = $length;
        $this->characterSet = $characterSet;
    }
}
