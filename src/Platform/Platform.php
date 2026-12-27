<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Override;
use PhpDb\Sql\Argument\LiteralInterface as ArgumentLiteralInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Literal\TypedLiteral;
use PhpDb\Sql\Type\Bit;
use PhpDb\Sql\Type\BitVarying;
use PhpDb\Sql\Type\Character;
use PhpDb\Sql\Type\Date;
use PhpDb\Sql\Type\Decimal;
use PhpDb\Sql\Type\DoublePrecision;
use PhpDb\Sql\Type\Floating;
use PhpDb\Sql\Type\Integer;
use PhpDb\Sql\Type\Interval;
use PhpDb\Sql\Type\Numeric;
use PhpDb\Sql\Type\Real;
use PhpDb\Sql\Type\SmallInteger;
use PhpDb\Sql\Type\Time;
use PhpDb\Sql\Type\Timestamp;
use PhpDb\Sql\Type\Varchar;

use function count;
use function explode;
use function get_debug_type;
use function is_string;

/**
 * Standard SQL platform: renders the SQL:2023 Common Profile natively and constructs outside the
 * profile in standard form, bounded by the supplied capability set. Concrete and driver platforms
 * extend this class to override token-level spellings, type names, and typed literal rendering
 * for their own `PhpDb\<Driver>\Sql\Type\*` classes.
 *
 * @api
 */
class Platform extends AbstractPlatform
{
    public function __construct(
        private readonly CapabilitiesInterface $capabilities,
    ) {}

    #[Override]
    public function getCapabilities(): CapabilitiesInterface
    {
        return $this->capabilities;
    }

    #[Override]
    protected function processArgumentLiteral(ArgumentLiteralInterface $literal): string
    {
        $value = $literal->getValue();

        return match (true) {
            null === $value   => 'NULL',
            is_string($value) => $value,
            true === $value   => 'TRUE',
            false === $value  => 'FALSE',
            default           => (string) $value,
        };
    }

    protected function processIntervalLiteral(Interval $type, string $value): string
    {
        return "INTERVAL {$this->quoteStringValue(
            value: $value,
        )} {$this->renderIntervalQualifier(
     type: $type,
 )}";
    }

    #[Override]
    protected function processTypedLiteral(TypedLiteral $literal): string
    {
        $type  = $literal->getType();
        $value = $literal->getValue();

        if (null === $type) {
            return 'NULL';
        }

        if (! is_string($value)) {
            throw InvalidArgumentException::forInvalidLiteralValue(
                expected: 'a string',
                given: get_debug_type($value),
            );
        }

        return match (true) {
            $type instanceof Character, $type instanceof Varchar => $this->quoteStringValue(
                value: $value,
            ),
            $type instanceof Bit, $type instanceof BitVarying    => "X'{$value}'",
            $type instanceof Numeric,
            $type instanceof Decimal,
            $type instanceof Integer,
            $type instanceof SmallInteger,
            $type instanceof Floating,
            $type instanceof Real,
            $type instanceof DoublePrecision,
                => $value,
            $type instanceof Date                                => $this->processTypedValue(
                keyword: 'DATE',
                value: $value,
            ),
            $type instanceof Time                                => $this->processTypedValue(
                keyword: $type->withTimeZone() ? 'TIME WITH TIME ZONE' : 'TIME',
                value: $value,
            ),
            $type instanceof Timestamp                           => $this->processTypedValue(
                keyword: $type->withTimeZone() ? 'TIMESTAMP WITH TIME ZONE' : 'TIMESTAMP',
                value: $value,
            ),
            $type instanceof Interval                            => $this->processIntervalLiteral(
                type: $type,
                value: $value,
            ),
            default => throw InvalidArgumentException::forInvalidLiteralType(
                typeClass: $type::class,
            ),
        };
    }

    protected function processTypedValue(string $keyword, string $value): string
    {
        return "{$keyword} {$this->quoteStringValue(
     value: $value,
 )}";
    }

    protected function renderIntervalQualifier(Interval $type): string
    {
        $parts      = explode(' TO ', $type->getQualifier()->value);
        $leading    = $type->getLeadingPrecision();
        $fractional = $type->getFractionalPrecision();

        if (1 === count($parts)) {
            $precision = $leading ?? $fractional;

            return null === $precision ? $parts[0] : "{$parts[0]}({$precision})";
        }

        $startPart = $parts[0];
        $endPart   = $parts[1] ?? $startPart;
        $start     = null === $leading ? $startPart : "{$startPart}({$leading})";
        $end       = null === $fractional ? $endPart : "{$endPart}({$fractional})";

        return "{$start} TO {$end}";
    }
}
