<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

use function is_int;
use function is_string;
use function preg_match;
use function sprintf;

/**
 * A parsed parameter marker. It carries no value: positional placeholders carry a zero-based
 * ordinal in order of appearance, named placeholders carry the name after the colon.
 *
 * @api
 */
final readonly class Placeholder implements ExpressionInterface
{
    private function __construct(
        private int|string $key,
    ) {}

    public static function named(string $name): ExpressionInterface
    {
        if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw InvalidArgumentException::forInvalidPlaceholderName(
                name: $name,
            );
        }

        return new self(
            key: $name,
        );
    }

    public static function positional(int $ordinal): ExpressionInterface
    {
        if ($ordinal < 0) {
            throw InvalidArgumentException::forInvalidPlaceholderOrdinal(
                ordinal: $ordinal,
            );
        }

        return new self(
            key: $ordinal,
        );
    }

    /**
     * Textual identity used in error messages: the placeholder name or "?" followed by the
     * one-based position.
     */
    public function describe(): string
    {
        return is_string($this->key) ? ":{$this->key}" : sprintf('?%d', $this->key + 1);
    }

    public function getName(): ?string
    {
        return is_string($this->key) ? $this->key : null;
    }

    public function getOrdinal(): ?int
    {
        return is_int($this->key) ? $this->key : null;
    }

    public function isNamed(): bool
    {
        return is_string($this->key);
    }

    public function isPositional(): bool
    {
        return is_int($this->key);
    }
}
