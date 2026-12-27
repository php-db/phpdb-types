<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use Override;
use PhpDb\Sql\Platform\CapabilitiesInterface;
use PhpDb\Sql\Platform\Platform;

/**
 * Test fixture standing in for a driver platform with numbered placeholders such as PostgreSQL.
 */
final class NumberedPlatform extends Platform
{
    public function __construct(CapabilitiesInterface $capabilities)
    {
        parent::__construct($capabilities);
    }

    #[Override]
    protected function formatPlaceholder(int $position): string
    {
        return "\${$position}";
    }
}
