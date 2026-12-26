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
        public mixed $value,
        public ?ParameterType $type = null,
    ) {}
}
