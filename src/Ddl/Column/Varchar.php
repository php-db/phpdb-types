<?php

declare(strict_types=1);

namespace PhpDb\Sql\Ddl\Column;

use Override;
use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\KeywordInterface;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\Type\Varchar as VarcharType;

use function trim;

/**
 * Variable-length character column type: SQL `VARCHAR(n) [CHARACTER SET name] [COLLATE name]`.
 *
 * @api
 */
class Varchar extends VarcharType implements
    CharacterSetInterface,
    CollationInterface,
    KeywordInterface,
    LengthInterface
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength(
                    type: 'VARCHAR',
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

    public protected(set) ?string $collation {
        set(?string $collation) {
            if (null !== $collation && '' === trim($collation)) {
                throw InvalidArgumentException::forEmptyCollation();
            }

            $this->collation = $collation;
        }
    }

    public function __construct(
        int $length,
        ?string $characterSet = null,
        ?string $collation = null,
    ) {
        $this->length       = $length;
        $this->characterSet = $characterSet;
        $this->collation    = $collation;
    }

    #[Override]
    public function __toString(): string
    {
        $declaration = "{$this->keyword}({$this->length})";

        if (null !== $this->characterSet) {
            $declaration .= " CHARACTER SET {$this->characterSet}";
        }

        if (null !== $this->collation) {
            $declaration .= " COLLATE {$this->collation}";
        }

        return $declaration;
    }
}
