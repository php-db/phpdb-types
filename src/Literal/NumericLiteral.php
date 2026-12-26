<?php

declare(strict_types=1);

namespace PhpDb\Sql\Literal;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function preg_match;

/**
 * An exact numeric literal from trusted SQL text, stored as its validated spelling so the
 * original precision and scale are preserved.
 *
 * @api
 */
final readonly class NumericLiteral implements LiteralInterface
{
    private function __construct(
        private string $digits,
    ) {}

    /**
     * @internal Created by the parser from trusted SQL text.
     */
    public static function fromSql(string $digits): LiteralInterface
    {
        if (1 !== preg_match('/^[+-]?\d+(?:_\d+)*(?:\.\d+(?:_\d+)*)?(?:[eE][+-]?\d+)?$/', $digits)) {
            throw InvalidArgumentException::forInvalidNumericLiteral($digits);
        }

        return new self($digits);
    }

    public function getDigits(): string
    {
        return $this->digits;
    }

    #[Override]
    public function getValue(): mixed
    {
        return $this->digits;
    }
}
