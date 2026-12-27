<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

/**
 * Interval: SQL `INTERVAL qualifier[(leading precision)]`, with optional leading and fractional
 * seconds precision depending on the qualifier.
 *
 * @api
 */
final readonly class Interval implements TypeInterface
{
    public function __construct(
        private IntervalQualifier $qualifier,
        private ?int $leadingPrecision = null,
        private ?int $fractionalPrecision = null,
    ) {
        $this->assertPrecisionsAllowed();
    }

    public function getFractionalPrecision(): ?int
    {
        return $this->fractionalPrecision;
    }

    public function getLeadingPrecision(): ?int
    {
        return $this->leadingPrecision;
    }

    public function getQualifier(): IntervalQualifier
    {
        return $this->qualifier;
    }

    private function assertPrecisionsAllowed(): void
    {
        if (null !== $this->leadingPrecision) {
            if (0 > $this->leadingPrecision) {
                throw InvalidArgumentException::forNegativeTypePrecision('INTERVAL', $this->leadingPrecision);
            }

            if (! $this->qualifier->allowsLeadingPrecision()) {
                throw InvalidArgumentException::forInvalidIntervalLeadingPrecision($this->qualifier);
            }
        }

        if (null !== $this->fractionalPrecision) {
            if (0 > $this->fractionalPrecision) {
                throw InvalidArgumentException::forNegativeTypePrecision('INTERVAL', $this->fractionalPrecision);
            }

            if (! $this->qualifier->allowsFractionalSecondsPrecision()) {
                throw InvalidArgumentException::forInvalidIntervalFractionalPrecision($this->qualifier);
            }
        }
    }
}
