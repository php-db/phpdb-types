<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\ExpressionInterface;

/**
 * Contract for a closed builder literal: int, bool, null, or validated numeric text only.
 *
 * @api
 */
interface LiteralInterface extends ExpressionInterface
{
    /**
     * @mago-expect lint:no-boolean-flag-parameter
     */
    public static function fromBool(bool $value): LiteralInterface;

    public static function fromInt(int $value): LiteralInterface;

    public static function fromNull(): LiteralInterface;

    public static function fromValidatedNumeric(string $digits): LiteralInterface;

    public function getValue(): int|bool|string|null;
}
