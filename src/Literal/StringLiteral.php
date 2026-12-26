<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;

/**
 * A character string literal from trusted SQL text. The value is the decoded string content; the
 * emitter doubles single quotes when rendering it.
 *
 * @api
 */
final readonly class StringLiteral implements ExpressionInterface
{
    private function __construct(
        private string $value,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
