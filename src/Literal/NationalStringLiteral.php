<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;

/**
 * A national character string literal (`N'...'`), stored as its decoded content.
 *
 * @api
 */
final readonly class NationalStringLiteral implements LiteralInterface
{
    private function __construct(
        private string $value,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(string $value): LiteralInterface
    {
        return new self($value);
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
