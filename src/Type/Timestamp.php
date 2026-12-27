<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Timestamp: SQL `TIMESTAMP[(p)] [WITH TIME ZONE]`, with optional fractional seconds precision
 * and time zone attribute.
 *
 * @api
 */
class Timestamp implements TypeInterface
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

    public function getPrecision(): ?int
    {
        return $this->precision;
    }

    public function withTimeZone(): bool
    {
        return $this->withTimeZone;
    }
}
