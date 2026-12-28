<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use Stringable;

/**
 * Contract for a SQL keyword-bearing entity.
 *
 * Implementations expose read-only keyword and alias properties and are castable to the keyword
 * string.
 *
 * @api
 */
interface KeywordInterface extends Stringable
{
    public string $keyword { get; }

    public ?string $alias { get; }
}
