<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that carries a precision parameter.
 *
 * @api
 */
interface PrecisionInterface
{
    public ?int $precision { get; }
}
