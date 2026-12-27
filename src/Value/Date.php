<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Date as DateType;
use PhpDb\Sql\ValueInterface;

/**
 * A date value.
 *
 * @api
 */
class Date extends DateType implements ValueInterface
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
