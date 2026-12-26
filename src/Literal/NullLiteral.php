<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;

/**
 * The `NULL` literal from trusted SQL text.
 *
 * @api
 */
final readonly class NullLiteral implements ExpressionInterface
{
    private function __construct() {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(): self
    {
        return new self();
    }
}
