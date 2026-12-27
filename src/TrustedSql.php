<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * The explicit trust boundary for developer-authored SQL fragments. Text passed here is emitted
 * verbatim and is never derived from runtime values.
 *
 * @api
 */
final class TrustedSql
{
    public static function expression(string $sql): ExpressionInterface
    {
        return Expression::fromTrustedSql(
            sql: $sql,
        );
    }

    public static function literal(string $sql): ExpressionInterface
    {
        return Literal::fromTrustedSql(
            sql: $sql,
        );
    }
}
