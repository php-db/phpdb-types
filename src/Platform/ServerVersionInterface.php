<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

/**
 * Contract for a parsed server version.
 *
 * @api
 */
interface ServerVersionInterface
{
    public static function fromString(string $version): ServerVersionInterface;

    public function getMajor(): int;

    public function getMinor(): int;

    public function getPatch(): int;

    public function __toString(): string;
}
