<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that exposes a keyword modifier property.
 *
 * @api
 */
interface ModifierInterface
{
    public ?string $modifier { get; }
}
