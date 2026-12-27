<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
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
