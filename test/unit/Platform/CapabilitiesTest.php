<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Platform\Capabilities;
use PhpDb\Sql\Platform\SqlFeature;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Capabilities::class)]
final class CapabilitiesTest extends TestCase
{
    #[Test]
    public function itAlwaysSupportsCoreAndOnlyListedOptionalFeatures(): void
    {
        $capabilities = new Capabilities(
            features: [SqlFeature::F292, SqlFeature::T626],
            maxParameters: 65_535,
        );

        static::assertTrue($capabilities->supports(SqlFeature::CORE));
        static::assertTrue($capabilities->supports(SqlFeature::F292));
        static::assertTrue($capabilities->supports(SqlFeature::T626));
        static::assertFalse($capabilities->supports(SqlFeature::T054));
        static::assertSame(65_535, $capabilities->maxParameters());
    }

    #[Test]
    public function itRejectsANonPositiveParameterLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Capabilities(
            features: [],
            maxParameters: 0,
        );
    }
}
