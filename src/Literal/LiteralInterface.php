<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use PhpDb\Sql\ExpressionInterface;

/**
 * Contract for every parser-created typed literal node. Concrete literal classes expose their
 * type-specific accessors; callers that only need the literal contract use this interface.
 *
 * @api
 */
interface LiteralInterface extends ExpressionInterface
{
    public function getValue(): mixed;
}
