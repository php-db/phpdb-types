<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use PhpDb\Sql\Type\Interval as IntervalType;
use PhpDb\Sql\ValueInterface;

/**
 * An interval value.
 *
 * @api
 */
class Interval extends IntervalType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }
}
