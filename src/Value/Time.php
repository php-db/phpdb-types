<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Time as TimeType;
use PhpDb\Sql\ValueInterface;

/**
 * A time value.
 *
 * @api
 */
class Time extends TimeType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value, ?int $precision = null, bool $withTimeZone = false)
    {
        parent::__construct($precision, $withTimeZone);
        $this->value = $value;
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
