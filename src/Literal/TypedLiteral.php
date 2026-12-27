<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;
use PhpDb\Sql\TypeInterface;
use PhpDb\Sql\ValueInterface;

/**
 * A literal authored in trusted SQL text, represented by a typed value that is both its SQL
 * type descriptor and its decoded payload. The parser is the only intended creator.
 *
 * @api
 */
final readonly class TypedLiteral implements LiteralInterface
{
    private function __construct(
        private (TypeInterface&ValueInterface)|null $value,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text only.
     */
    #[Override]
    public static function fromSql((TypeInterface&ValueInterface)|null $value): LiteralInterface
    {
        return new self(
            value: $value,
        );
    }

    #[Override]
    public function getType(): ?TypeInterface
    {
        return $this->value;
    }

    #[Override]
    public function getValue(): string|bool|null
    {
        return $this->value?->getValue();
    }
}
