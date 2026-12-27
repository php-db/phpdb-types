<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Bit as BitType;
use PhpDb\Sql\ValueInterface;

/**
 * A fixed-length bit string value.
 *
 * @api
 */
class Bit extends BitType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value, int $length = 1)
    {
        parent::__construct($length);
        $this->value = $value;
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
