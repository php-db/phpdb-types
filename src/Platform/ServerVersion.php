<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use PhpDb\Sql\Exception\InvalidArgumentException;

use function preg_match;
use function sprintf;

/**
 * @api
 */
final readonly class ServerVersion
{
    private function __construct(
        public int $major,
        public int $minor,
        public int $patch,
    ) {}

    public static function fromString(string $version): self
    {
        $matches = [];
        $matched = preg_match('/^(\d+)\.(\d+)\.(\d+)(?:[-+].*)?$/', $version, $matches);

        if (1 !== $matched) {
            throw InvalidArgumentException::forInvalidServerVersion($version);
        }

        return new self(
            major: (int) ($matches[1] ?? 0),
            minor: (int) ($matches[2] ?? 0),
            patch: (int) ($matches[3] ?? 0),
        );
    }

    public function __toString(): string
    {
        return sprintf('%d.%d.%d', $this->major, $this->minor, $this->patch);
    }
}
