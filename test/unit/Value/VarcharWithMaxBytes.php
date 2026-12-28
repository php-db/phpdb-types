<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Value;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Value\Varchar;

use function strlen;

/**
 * Test fixture proving a driver value subclass can validate its payload in the value hook.
 */
final class VarcharWithMaxBytes extends Varchar
{
    private const int MAX_BYTES = 3;

    public protected(set) string $value {
        set(string $value) {
            if (strlen($value) > self::MAX_BYTES) {
                throw InvalidArgumentException::forInvalidLiteralValue(
                    expected: 'a string of at most ' . self::MAX_BYTES . ' bytes',
                    given: strlen($value) . ' bytes',
                );
            }

            $this->value = $value;
        }
    }
}
