<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\TypeInterface;

/**
 * Contract for a parser-created typed literal: a SQL type descriptor paired with its decoded
 * payload. The untyped NULL literal carries a null type and a null value.
 *
 * @api
 */
interface LiteralInterface extends ExpressionInterface
{
    /**
     * @internal Created by the parser from trusted SQL text only; runtime code must never
     *           manufacture a literal node.
     */
    public static function fromSql(?TypeInterface $type, string|bool|null $value): LiteralInterface;

    public function getType(): ?TypeInterface;

    public function getValue(): string|bool|null;
}
