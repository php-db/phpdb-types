<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that carries a length parameter.
 *
 * @api
 */
interface LengthInterface
{
    public ?int $length { get; }
}
