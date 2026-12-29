<?php

declare(strict_types=1);

namespace PhpDb\Sql\Ddl\Column;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\PrecisionInterface;
use PhpDb\Sql\Type\Timestamp as TimestampType;

/**
 * Timestamp column type: SQL `TIMESTAMP[(p)] [WITH TIME ZONE]`.
 *
 * @api
 */
class Timestamp extends TimestampType implements PrecisionInterface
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
