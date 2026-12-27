<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Platform\ServerVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Stringable;

#[CoversClass(ServerVersion::class)]
final class ServerVersionTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidVersions(): iterable
    {
        yield 'missing patch' => ['8.3'];
        yield 'non numeric part' => ['8.3.x'];
        yield 'prefixed' => ['v8.3.2'];
        yield 'empty' => [''];
    }

    #[Test]
    public function itIgnoresReleaseSuffixes(): void
    {
        $version = ServerVersion::fromString(
            version: '10.11.6-MariaDB',
        );

        static::assertSame('10.11.6', (string) $version);
    }

    #[Test]
    public function itParsesMajorMinorPatch(): void
    {
        $version = ServerVersion::fromString(
            version: '8.3.12',
        );

        static::assertInstanceOf(Stringable::class, $version);
        static::assertSame(8, $version->getMajor());
        static::assertSame(3, $version->getMinor());
        static::assertSame(12, $version->getPatch());
        static::assertSame('8.3.12', (string) $version);
    }

    #[Test]
    #[DataProvider('invalidVersions')]
    public function itRejectsMalformedVersions(string $version): void
    {
        $this->expectException(InvalidArgumentException::class);

        ServerVersion::fromString(
            version: $version,
        );
    }
}
