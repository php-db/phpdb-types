<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\ParameterType;

/**
 * @api
 */
final readonly class Value
{
    public function __construct(
        public mixed $value,
        public ?ParameterType $type = null,
    ) {}
}
