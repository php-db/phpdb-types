<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that exposes a keyword qualifier property.
 *
 * @api
 */
interface QualifierInterface
{
    public ?string $qualifier { get; }
}
