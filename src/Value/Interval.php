<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Interval as IntervalType;
use PhpDb\Sql\Type\IntervalQualifier;
use PhpDb\Sql\ValueInterface;

/**
 * An interval value.
 *
 * @api
 */
class Interval extends IntervalType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(
        string $value,
        IntervalQualifier $qualifier,
        ?int $leadingPrecision = null,
        ?int $fractionalPrecision = null,
    ) {
        parent::__construct($qualifier, $leadingPrecision, $fractionalPrecision);
        $this->value = $value;
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
