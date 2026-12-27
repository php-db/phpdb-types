<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use PhpDb\Sql\Argument\LiteralInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function is_int;

/**
 * Standard `OFFSET n ROWS` clause. Dialect rewriters translate this node into native offset
 * syntax where the platform requires it.
 *
 * @api
 */
final readonly class Offset implements SqlInterface
{
    public function __construct(
        private LiteralInterface|int $count,
    ) {
        if (is_int($count) && $count < 0) {
            throw InvalidArgumentException::forNegativeOffset(
                offset: $count,
            );
        }
    }

    public function getCount(): LiteralInterface|int
    {
        return $this->count;
    }
}
