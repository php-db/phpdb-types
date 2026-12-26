<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

/**
 * Contract for a platform capability profile.
 *
 * @api
 */
interface CapabilitiesInterface
{
    public function maxParameters(): int;

    public function supports(SqlFeature $feature): bool;
}
