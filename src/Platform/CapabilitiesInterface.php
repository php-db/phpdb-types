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

    /**
     * Every SQL:2023 Common Profile feature is always supported. Features outside the profile are
     * supported only when the profile lists them.
     */
    public function supports(SqlFeature $feature): bool;
}
