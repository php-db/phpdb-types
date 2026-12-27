<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Time: SQL `TIME[(p)] [WITH TIME ZONE]`, with optional fractional seconds precision and time
 * zone attribute.
 *
 * @api
 */
readonly class Time implements TypeInterface
{
    public function __construct(
        private ?int $precision = null,
        private bool $withTimeZone = false,
    ) {
        if (null !== $precision && 0 > $precision) {
            throw InvalidArgumentException::forNegativeTypePrecision('TIME', $precision);
        }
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
