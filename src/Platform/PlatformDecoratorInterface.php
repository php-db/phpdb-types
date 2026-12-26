<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

/**
 * @api
 */
interface PlatformDecoratorInterface extends PlatformInterface
{
    public function setDecoratedPlatform(PlatformInterface $platform): void;
}
