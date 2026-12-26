<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;

/**
 * A `DATE '...'` literal from trusted SQL text, stored as its date string content.
 *
 * @api
 */
final readonly class DateLiteral implements LiteralInterface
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
