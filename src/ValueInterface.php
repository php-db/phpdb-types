<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a typed SQL value representation. A concrete value carries its type identity and
 * exposes its payload through the value property.
 *
 * @api
 */
interface ValueInterface extends TypeInterface
{
    public string|bool|null $value { get; }
}
