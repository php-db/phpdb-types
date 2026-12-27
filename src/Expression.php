<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use PhpDb\Sql\Exception\InvalidArgumentException;

use function trim;

/**
 * Raw trusted SQL expression text emitted verbatim. Construct only through the parser or
 * {@see TrustedSql::expression()}; runtime values must be {@see Argument\Value} parameters.
 *
 * @api
 */
final readonly class Expression implements ExpressionInterface
{
    private function __construct(
        private string $sql,
    ) {}

    /**
     * @internal Construction is restricted to the parser and {@see TrustedSql}. Runtime code
     *           must call {@see TrustedSql::expression()}.
     */
    public static function fromTrustedSql(string $sql): ExpressionInterface
    {
        if ('' === trim($sql)) {
            throw InvalidArgumentException::forEmptySqlFragment();
        }

        return new self(
            sql: $sql,
        );
    }

    public function getSql(): string
    {
        return $this->sql;
    }
}
