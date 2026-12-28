<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that specifies a collation.
 *
 * @api
 */
interface CollationInterface
{
    public ?string $collation { get; }
}
