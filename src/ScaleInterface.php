<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that carries a scale parameter.
 *
 * @api
 */
interface ScaleInterface
{
    public ?int $scale { get; }
}
