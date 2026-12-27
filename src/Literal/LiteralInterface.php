<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\TypeInterface;
use PhpDb\Sql\ValueInterface;

/**
 * Contract for a parser-created typed literal: a typed value representation that is both its
 * SQL type descriptor and its decoded payload. The untyped NULL literal carries null.
 *
 * @api
 */
interface LiteralInterface extends ExpressionInterface
{
    /**
     * @internal Created by the parser from trusted SQL text only; runtime code must never
     *           manufacture a literal node.
     */
    public static function fromSql((TypeInterface&ValueInterface)|null $value): LiteralInterface;

    public function getType(): ?TypeInterface;

    public function getValue(): string|bool|null;
}
