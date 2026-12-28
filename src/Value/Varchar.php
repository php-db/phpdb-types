<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use PhpDb\Sql\Type\Varchar as VarcharType;
use PhpDb\Sql\ValueInterface;

/**
 * A variable-length character string value.
 *
 * @api
 */
class Varchar extends VarcharType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }
}
