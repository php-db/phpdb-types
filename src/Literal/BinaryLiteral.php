<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function preg_match;

/**
 * A binary string literal (`X'...'`) from trusted SQL text, stored as an even-length run of
 * hexadecimal digits.
 *
 * @api
 */
final readonly class BinaryLiteral implements LiteralInterface
{
    private function __construct(
        private string $hexDigits,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(string $hexDigits): LiteralInterface
    {
        if (1 !== preg_match('/^(?:[0-9A-Fa-f]{2})*$/', $hexDigits)) {
            throw InvalidArgumentException::forInvalidBinaryLiteral($hexDigits);
        }

        return new self($hexDigits);
    }

    public function getHexDigits(): string
    {
        return $this->hexDigits;
    }

    #[Override]
    public function getValue(): mixed
    {
        return $this->hexDigits;
    }
}
