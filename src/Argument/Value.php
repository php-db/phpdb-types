<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\ParameterType;

/**
 * @api
 */
final readonly class Value implements ExpressionInterface
{
    public function __construct(
        private mixed $value,
        private ?ParameterType $type = null,
    ) {}

    public function getType(): ?ParameterType
    {
        return $this->type;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }
}
