<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use PhpDb\Sql\Argument\Literal;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function is_int;

/**
 * Standard `FETCH FIRST n ROWS ONLY` clause. Dialect rewriters translate this node into native
 * `LIMIT` syntax where the platform requires it.
 *
 * @api
 */
final readonly class FetchFirst implements SqlInterface
{
    public function __construct(
        public int|Literal $count,
        public bool $withTies = false,
    ) {
        if (is_int($count) && $count < 1) {
            throw InvalidArgumentException::forNonPositiveLimit('FETCH FIRST', $count);
        }
    }
}
