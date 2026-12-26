<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use PhpDb\Sql\CompiledStatement;
use PhpDb\Sql\SqlInterface;

/**
 * @api
 */
interface PlatformInterface
{
    public function compile(SqlInterface $sqlObject): CompiledStatement;

    public function getCapabilities(): Capabilities;
}
