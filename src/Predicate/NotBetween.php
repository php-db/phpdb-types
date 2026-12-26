<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\ExpressionInterface;

/**
 * `left NOT BETWEEN low AND high`.
 *
 * @api
 */
final readonly class NotBetween implements PredicateInterface
{
    public function __construct(
        private ExpressionInterface $left,
        private ExpressionInterface $low,
        private ExpressionInterface $high,
    ) {}

    public function getHigh(): ExpressionInterface
    {
        return $this->high;
    }

    public function getLeft(): ExpressionInterface
    {
        return $this->left;
    }

    public function getLow(): ExpressionInterface
    {
        return $this->low;
    }
}
