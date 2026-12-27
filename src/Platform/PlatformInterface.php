<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use PhpDb\Sql\CompiledStatementInterface;
use PhpDb\Sql\SqlInterface;

/**
 * @api
 */
interface PlatformInterface
{
    public function compile(SqlInterface $sqlObject): CompiledStatementInterface;

    public function getCapabilities(): CapabilitiesInterface;
}
