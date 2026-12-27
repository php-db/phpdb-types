<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * A set operation over two query expressions. Nested operands are retained in the tree so the
 * platform can preserve grouping when rendering.
 *
 * @api
 */
final readonly class Combine implements SqlInterface
{
    public function __construct(
        private SelectInterface|self $left,
        private SelectInterface|self $right,
        private SetOperator $operator,
        private ?Quantifier $quantifier = null,
    ) {}

    public function combine(
        SelectInterface $select,
        SetOperator $operator,
        ?Quantifier $quantifier = null,
    ): self {
        return new self(
            left: $this,
            right: $select,
            operator: $operator,
            quantifier: $quantifier,
        );
    }

    public function getLeft(): SelectInterface|self
    {
        return $this->left;
    }

    public function getOperator(): SetOperator
    {
        return $this->operator;
    }

    public function getQuantifier(): ?Quantifier
    {
        return $this->quantifier;
    }

    public function getRight(): SelectInterface|self
    {
        return $this->right;
    }
}
