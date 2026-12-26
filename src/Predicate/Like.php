<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\ExpressionInterface;

/**
 * `left LIKE pattern [ESCAPE escape]`.
 *
 * @api
 */
final readonly class Like implements PredicateInterface
{
    public function __construct(
        private ExpressionInterface $left,
        private ExpressionInterface $pattern,
        private ?ExpressionInterface $escape = null,
    ) {}

    public function getEscape(): ?ExpressionInterface
    {
        return $this->escape;
    }

    public function getLeft(): ExpressionInterface
    {
        return $this->left;
    }

    public function getPattern(): ExpressionInterface
    {
        return $this->pattern;
    }
}
