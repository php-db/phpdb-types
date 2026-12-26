<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\ExpressionInterface;

/**
 * `left IS NULL`.
 *
 * @api
 */
final readonly class IsNull implements PredicateInterface
{
    public function __construct(
        private ExpressionInterface $left,
    ) {}

    public function getLeft(): ExpressionInterface
    {
        return $this->left;
    }
}
