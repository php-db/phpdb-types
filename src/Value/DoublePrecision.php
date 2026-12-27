<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\DoublePrecision as DoublePrecisionType;
use PhpDb\Sql\ValueInterface;

/**
 * A double-precision value.
 *
 * @api
 */
class DoublePrecision extends DoublePrecisionType implements ValueInterface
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
