<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Override;

/**
 * Standard SQL platform: renders SQL-92 core natively and later-edition constructs in standard
 * form, bounded by the supplied capability set.
 *
 * @api
 */
final class Platform extends AbstractPlatform
{
    public function __construct(
        private readonly Capabilities $capabilities,
    ) {}

    #[Override]
    public function getCapabilities(): Capabilities
    {
        return $this->capabilities;
    }
}
