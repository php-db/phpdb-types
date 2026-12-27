<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\TypeInterface;

/**
 * A bound runtime value.
 *
 * The optional type descriptor names the SQL type. The driver reads the descriptor directly
 * and normalizes the PHP value.
 *
 * @api
 */
final readonly class Value implements ExpressionInterface
{
    public function __construct(
        private mixed $value,
        private ?TypeInterface $type = null,
    ) {}

    public function getType(): ?TypeInterface
    {
        return $this->type;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }
}
