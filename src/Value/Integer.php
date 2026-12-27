<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Integer as IntegerType;
use PhpDb\Sql\ValueInterface;

/**
 * An integer value.
 *
 * @api
 */
class Integer extends IntegerType implements ValueInterface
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
