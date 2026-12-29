<?php

declare(strict_types=1);

namespace PhpDb\Sql\Ddl\Column;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Type\Interval as IntervalType;
use PhpDb\Sql\Type\IntervalQualifier;

/**
 * Interval column type: SQL `INTERVAL qualifier[(leading precision)]`, with optional leading and
 * fractional seconds precision depending on the qualifier.
 *
 * @api
 */
class Interval extends IntervalType
{
    public protected(set) IntervalQualifier $qualifier;

    public protected(set) ?int $leadingPrecision {
        set(?int $leadingPrecision) {
            if (null !== $leadingPrecision) {
                if (0 > $leadingPrecision) {
                    throw InvalidArgumentException::forNegativeTypePrecision(
                        type: 'INTERVAL',
                        precision: $leadingPrecision,
                    );
                }

                if (! $this->qualifier->allowsLeadingPrecision()) {
                    throw InvalidArgumentException::forInvalidIntervalLeadingPrecision(
                        qualifier: $this->qualifier,
                    );
                }
            }

            $this->leadingPrecision = $leadingPrecision;
        }
    }

    public protected(set) ?int $fractionalPrecision {
        set(?int $fractionalPrecision) {
            if (null !== $fractionalPrecision) {
                if (0 > $fractionalPrecision) {
                    throw InvalidArgumentException::forNegativeTypePrecision(
                        type: 'INTERVAL',
                        precision: $fractionalPrecision,
                    );
                }

                if (! $this->qualifier->allowsFractionalSecondsPrecision()) {
                    throw InvalidArgumentException::forInvalidIntervalFractionalPrecision(
                        qualifier: $this->qualifier,
                    );
                }
            }

            $this->fractionalPrecision = $fractionalPrecision;
        }
    }

    public function __construct(
        IntervalQualifier $qualifier,
        ?int $leadingPrecision = null,
        ?int $fractionalPrecision = null,
    ) {
        $this->qualifier           = $qualifier;
        $this->leadingPrecision    = $leadingPrecision;
        $this->fractionalPrecision = $fractionalPrecision;
    }
}
