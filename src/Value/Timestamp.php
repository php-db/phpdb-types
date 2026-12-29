<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use PhpDb\Sql\Type\Timestamp as TimestampType;
use PhpDb\Sql\ValueInterface;

/**
 * A timestamp value.
 *
 * @api
 */
class Timestamp extends TimestampType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }
}
