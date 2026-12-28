<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use PhpDb\Sql\Type\SmallInteger as SmallIntegerType;
use PhpDb\Sql\ValueInterface;

/**
 * A small integer value.
 *
 * @api
 */
class SmallInteger extends SmallIntegerType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }
}
