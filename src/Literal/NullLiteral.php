<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;

/**
 * The `NULL` literal from trusted SQL text.
 *
 * @api
 */
final readonly class NullLiteral implements LiteralInterface
{
    private function __construct() {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(): LiteralInterface
    {
        return new self();
    }

    #[Override]
    public function getValue(): mixed
    {
        return null;
    }
}
