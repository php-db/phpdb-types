<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

/**
 * One SQL identifier name. The name is quoted whole by the platform; it is never split, parsed,
 * or concatenated into SQL text.
 *
 * @api
 */
final readonly class Identifier implements ExpressionInterface
{
    public function __construct(
        private string $name,
    ) {
        if ('' === $name) {
            throw InvalidArgumentException::forEmptyIdentifier();
        }
    }

    public function getName(): string
    {
        return $this->name;
    }
}
