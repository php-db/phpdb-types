<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\TypeInterface;

/**
 * Timestamp: SQL `TIMESTAMP[(p)] [WITH TIME ZONE]`, with optional fractional seconds precision
 * and time zone attribute.
 *
 * @api
 */
class Timestamp implements PrecisionInterface, TypeInterface
{
    public protected(set) ?int $precision {
        set(?int $precision) {
            if (null !== $precision && 0 > $precision) {
                throw InvalidArgumentException::forNegativeTypePrecision(
                    type: 'TIMESTAMP',
                    precision: $precision,
                );
            }

            $this->precision = $precision;
        }
    }

    public protected(set) bool $withTimeZone;

    public function __construct(?int $precision = null, bool $withTimeZone = false)
    {
        $this->precision    = $precision;
        $this->withTimeZone = $withTimeZone;
    }
}
