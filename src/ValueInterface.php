<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a typed SQL value representation. A concrete value class extends the matching
 * `PhpDb\Sql\Type\*` descriptor, inherits `TypeInterface`, and supplies its payload here.
 *
 * @api
 */
interface ValueInterface
{
    public function getValue(): string|bool|null;
}
