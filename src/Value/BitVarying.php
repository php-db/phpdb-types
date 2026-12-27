<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\BitVarying as BitVaryingType;
use PhpDb\Sql\ValueInterface;

/**
 * A variable-length bit string value.
 *
 * @api
 */
class BitVarying extends BitVaryingType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value, int $length)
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
