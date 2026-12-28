<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function preg_match;

/**
 * Closed builder literal: only int, bool, null, and validated numeric text can be expressed.
 * Numeric text follows the SQL:2023 underscore rule: underscores may appear between digits.
 * There is deliberately no runtime string factory; runtime values are typed objects in the
 * `PhpDb\Sql\Value` namespace.
 *
 * @api
 */
final readonly class Literal implements LiteralInterface
{
    private function __construct(
        private int|bool|string|null $value,
    ) {}

    #[Override]
    public static function fromBool(bool $value): LiteralInterface
    {
        return new self(
            value: $value,
        );
    }

    #[Override]
    public static function fromInt(int $value): LiteralInterface
    {
        return new self(
            value: $value,
        );
    }

    #[Override]
    public static function fromNull(): LiteralInterface
    {
        return new self(
            value: null,
        );
    }

    #[Override]
    public static function fromValidatedNumeric(string $digits): LiteralInterface
    {
        if (1 !== preg_match('/^[+-]?[0-9]+(?:_[0-9]+)*(?:\.[0-9]+(?:_[0-9]+)*)?\z/', $digits)) {
            throw InvalidArgumentException::forInvalidValidatedNumeric(
                digits: $digits,
            );
        }

        return new self(
            value: $digits,
        );
    }

    #[Override]
    public function getValue(): int|bool|string|null
    {
        return $this->value;
    }
}
