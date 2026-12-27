<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Exception;

use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Exception\ExceptionInterface;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Exception\RuntimeException;
use PhpDb\Sql\Exception\UnsupportedFeatureException;
use PhpDb\Sql\Platform\SqlFeature;
use PhpDb\Sql\SourceSpan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvalidArgumentException::class)]
#[CoversClass(RuntimeException::class)]
#[CoversClass(UnsupportedFeatureException::class)]
final class ExceptionTest extends TestCase
{
    #[Test]
    public function invalidPlacementAndPlaceholderMismatchUseNamedConstructors(): void
    {
        $placement = InvalidArgumentException::forInvalidPlacement(
            position: 'identifier',
            nodeClass: Value::class,
        );
        $mismatch = InvalidArgumentException::forPlaceholderCountMismatch(
            emitted: 2,
            collected: 1,
        );

        static::assertInstanceOf(ExceptionInterface::class, $placement);
        static::assertSame(
            'Node "PhpDb\\Sql\\Argument\\Value" is not allowed in "identifier" position.',
            $placement->getMessage(),
        );
        static::assertSame(
            'Emitted placeholder count (2) does not match collected parameter count (1).',
            $mismatch->getMessage(),
        );
    }

    #[Test]
    public function unsupportedFeatureCarriesFeatureSpanAndPlatform(): void
    {
        $span = new SourceSpan(
            startLine: 1,
            startColumn: 2,
            endLine: 1,
            endColumn: 8,
        );
        $exception = UnsupportedFeatureException::forUnsupportedFeature(
            feature: SqlFeature::T626,
            span: $span,
            platformName: 'sqlite',
        );

        static::assertInstanceOf(ExceptionInterface::class, $exception);
        static::assertSame(SqlFeature::T626, $exception->getFeature());
        static::assertSame($span, $exception->getSourceSpan());
        static::assertSame('sqlite', $exception->getPlatformName());
        static::assertSame(
            'SQL feature "T626" is not supported by platform "sqlite". At line 1, column 2.',
            $exception->getMessage(),
        );
    }
}
