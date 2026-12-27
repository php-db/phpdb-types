<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use PhpDb\Sql\Argument\LiteralInterface;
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
        private int|LiteralInterface $count,
        private bool $withTies = false,
    ) {
        if (is_int($count) && $count < 1) {
            throw InvalidArgumentException::forNonPositiveLimit(
                method: 'FETCH FIRST',
                value: $count,
            );
        }
    }

    public function getCount(): int|LiteralInterface
    {
        return $this->count;
    }

    public function withTies(): bool
    {
        return $this->withTies;
    }
}
