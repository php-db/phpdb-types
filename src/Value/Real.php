<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Real as RealType;
use PhpDb\Sql\ValueInterface;

/**
 * A real value.
 *
 * @api
 */
class Real extends RealType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
