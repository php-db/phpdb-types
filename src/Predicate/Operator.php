<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

use function in_array;

/**
 * A binary comparison: left operator right.
 *
 * @api
 */
final readonly class Operator implements PredicateInterface
{
    private const array SYMBOLS = ['=', '<>', '<', '<=', '>', '>='];

    public function __construct(
        private ExpressionInterface $left,
        private string $operator,
        private ExpressionInterface $right,
    ) {
        if (! in_array($operator, self::SYMBOLS, strict: true)) {
            throw InvalidArgumentException::forInvalidOperator(
                operator: $operator,
            );
        }
    }

    public function getLeft(): ExpressionInterface
    {
        return $this->left;
    }

    public function getOperator(): string
    {
        return $this->operator;
    }

    public function getRight(): ExpressionInterface
    {
        return $this->right;
    }
}
