<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;

/**
 * A boolean literal from trusted SQL text (`TRUE` or `FALSE`).
 *
 * @api
 */
final readonly class BooleanLiteral implements ExpressionInterface
{
    private function __construct(
        private bool $value,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(bool $value): self
    {
        return new self($value);
    }

    public function getValue(): bool
    {
        return $this->value;
    }
}
