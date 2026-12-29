<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use PhpDb\Sql\Type\Numeric as NumericType;
use PhpDb\Sql\ValueInterface;

/**
 * An exact numeric value.
 *
 * @api
 */
class Numeric extends NumericType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }
}
