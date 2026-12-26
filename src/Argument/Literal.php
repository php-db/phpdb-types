<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

use function preg_match;

/**
 * Closed builder literal: only int, bool, null, and validated numeric text can be expressed.
 * There is deliberately no runtime string factory; runtime strings are bound as {@see Value}.
 *
 * @api
 */
final readonly class Literal implements ExpressionInterface
{
    private function __construct(
        private int|bool|string|null $value,
    ) {}

    public static function fromBool(bool $value): self
    {
        return new self($value);
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    public static function fromNull(): self
    {
        return new self(null);
    }

    public static function fromValidatedNumeric(string $digits): self
    {
        if (1 !== preg_match('/^[+-]?[0-9]+(\.[0-9]+)?$/', $digits)) {
            throw InvalidArgumentException::forInvalidValidatedNumeric($digits);
        }

        return new self($digits);
    }

    public function getValue(): int|bool|string|null
    {
        return $this->value;
    }
}
