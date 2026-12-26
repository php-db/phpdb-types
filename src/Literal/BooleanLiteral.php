<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;

/**
 * A boolean literal from trusted SQL text (`TRUE` or `FALSE`).
 *
 * @api
 */
final readonly class BooleanLiteral implements LiteralInterface
{
    private function __construct(
        private bool $value,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(bool $value): LiteralInterface
    {
        return new self($value);
    }

    #[Override]
    public function getValue(): bool
    {
        return $this->value;
    }
}
