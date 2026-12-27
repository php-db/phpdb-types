<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TypeInterface;

use function get_debug_type;
use function is_string;

/**
 * A literal authored in trusted SQL text, represented as its SQL type descriptor and decoded
 * payload. The parser is the only intended creator.
 *
 * @api
 */
final readonly class TypedLiteral implements LiteralInterface
{
    private function __construct(
        private ?TypeInterface $type,
        private string|bool|null $value,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text only.
     */
    #[Override]
    public static function fromSql(?TypeInterface $type, string|bool|null $value): LiteralInterface
    {
        self::assertValueMatchesType($type, $value);

        return new self($type, $value);
    }

    private static function assertValueMatchesType(?TypeInterface $type, string|bool|null $value): void
    {
        if (null === $type) {
            if (null !== $value) {
                throw InvalidArgumentException::forInvalidLiteralValue('null', get_debug_type($value));
            }

            return;
        }

        if (! is_string($value)) {
            throw InvalidArgumentException::forInvalidLiteralValue('a string', get_debug_type($value));
        }
    }

    #[Override]
    public function getType(): ?TypeInterface
    {
        return $this->type;
    }

    #[Override]
    public function getValue(): string|bool|null
    {
        return $this->value;
    }
}
