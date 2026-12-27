<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function preg_match;
use function sprintf;

/**
 * @api
 */
final readonly class ServerVersion implements ServerVersionInterface
{
    private function __construct(
        private int $major,
        private int $minor,
        private int $patch,
    ) {}

    #[Override]
    public static function fromString(string $version): ServerVersionInterface
    {
        $matches = [];
        $matched = preg_match('/^(\d+)\.(\d+)\.(\d+)(?:[-+].*)?$/', $version, $matches);

        if (1 !== $matched) {
            throw InvalidArgumentException::forInvalidServerVersion(
                version: $version,
            );
        }

        return new self(
            major: (int) ($matches[1] ?? 0),
            minor: (int) ($matches[2] ?? 0),
            patch: (int) ($matches[3] ?? 0),
        );
    }

    #[Override]
    public function getMajor(): int
    {
        return $this->major;
    }

    #[Override]
    public function getMinor(): int
    {
        return $this->minor;
    }

    #[Override]
    public function getPatch(): int
    {
        return $this->patch;
    }

    #[Override]
    public function __toString(): string
    {
        return sprintf('%d.%d.%d', $this->major, $this->minor, $this->patch);
    }
}
