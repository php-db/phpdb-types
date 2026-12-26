<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;

/**
 * A `TIMESTAMP '...'` literal from trusted SQL text, stored as its timestamp string content.
 *
 * @api
 */
final readonly class TimestampLiteral implements ExpressionInterface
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
