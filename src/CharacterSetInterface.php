<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a type that specifies a character set.
 *
 * @api
 */
interface CharacterSetInterface
{
    public ?string $characterSet { get; }
}
