<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Floating as FloatingType;
use PhpDb\Sql\ValueInterface;

/**
 * An approximate floating-point value.
 *
 * @api
 */
class Floating extends FloatingType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value, ?int $precision = null)
    {
        parent::__construct($precision);
        $this->value = $value;
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
