<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use PhpDb\Sql\Type\Decimal as DecimalType;
use PhpDb\Sql\ValueInterface;

/**
 * An exact decimal value.
 *
 * @api
 */
class Decimal extends DecimalType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }
}
