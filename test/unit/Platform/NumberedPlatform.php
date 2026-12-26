<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use Override;
use PhpDb\Sql\Platform\AbstractPlatform;
use PhpDb\Sql\Platform\CapabilitiesInterface;

/**
 * Test fixture standing in for a driver platform with numbered placeholders such as PostgreSQL.
 */
final class NumberedPlatform extends AbstractPlatform
{
    public function __construct(
        private readonly CapabilitiesInterface $capabilities,
    ) {}

    #[Override]
    public function getCapabilities(): CapabilitiesInterface
    {
        return $this->capabilities;
    }

    #[Override]
    protected function formatPlaceholder(int $position): string
    {
        return "\${$position}";
    }
}
