<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Value;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Value\Varchar;

use function strlen;

/**
 * Test fixture proving a driver value subclass can validate its payload in the value hook using
 * inherited type attributes.
 */
final class VarcharWithMaxBytes extends Varchar
{
    public protected(set) string $value {
        set(string $value) {
            if (strlen($value) > $this->length) {
                throw InvalidArgumentException::forInvalidLiteralValue(
                    expected: "a string of at most {$this->length} bytes",
                    given: strlen($value) . ' bytes',
                );
            }

            $this->value = $value;
        }
    }
}
