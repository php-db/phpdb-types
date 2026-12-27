<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Stringable;

/**
 * Contract for a parsed server version.
 *
 * @api
 */
interface ServerVersionInterface extends Stringable
{
    public static function fromString(string $version): ServerVersionInterface;

    public function getMajor(): int;

    public function getMinor(): int;

    public function getPatch(): int;
}
