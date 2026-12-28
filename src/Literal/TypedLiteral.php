<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;
use PhpDb\Sql\TypeInterface;
use PhpDb\Sql\ValueInterface;

/**
 * Typed literal wrapping a typed value representation that is both its SQL type descriptor and
 * its decoded payload. The untyped NULL literal carries null.
 *
 * @api
 */
final readonly class TypedLiteral implements LiteralInterface
{
    private function __construct(
        private (TypeInterface&ValueInterface)|null $value,
    ) {}

    /**
     * @internal Trusted construction only; runtime values use typed `PhpDb\Sql\Value\*` objects.
     */
    #[Override]
    public static function fromSql((TypeInterface&ValueInterface)|null $value): LiteralInterface
    {
        return new self(
            value: $value,
        );
    }

    #[Override]
    public function getValue(): string|bool|null
    {
        return $this->value?->value;
    }
}
