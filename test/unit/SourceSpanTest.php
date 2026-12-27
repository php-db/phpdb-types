<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\SourceSpan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SourceSpan::class)]
final class SourceSpanTest extends TestCase
{
    /**
     * @return iterable<string, array{array{int, int, int, int}}>
     */
    public static function invalidPositions(): iterable
    {
        yield 'zero start line' => [[0, 1, 1, 1]];
        yield 'zero start column' => [[1, 0, 1, 1]];
        yield 'zero end column' => [[1, 1, 1, 0]];
        yield 'end before start' => [[2, 5, 2, 4]];
        yield 'end line before start line' => [[2, 5, 1, 9]];
    }

    #[Test]
    public function itAcceptsZeroWidthSpansAtTheSamePosition(): void
    {
        $span = new SourceSpan(
            startLine: 2,
            startColumn: 5,
            endLine: 2,
            endColumn: 5,
        );

        static::assertSame(2, $span->getEndLine());
        static::assertSame(5, $span->getEndColumn());
    }

    #[Test]
    public function itPreservesOneBasedStartAndEndPositions(): void
    {
        $span = new SourceSpan(
            startLine: 1,
            startColumn: 2,
            endLine: 3,
            endColumn: 4,
        );

        static::assertSame(1, $span->getStartLine());
        static::assertSame(2, $span->getStartColumn());
        static::assertSame(3, $span->getEndLine());
        static::assertSame(4, $span->getEndColumn());
    }

    /**
     * @param array{int, int, int, int} $positions
     */
    #[Test]
    #[DataProvider('invalidPositions')]
    public function itRejectsInvalidCoordinates(array $positions): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SourceSpan(...$positions);
    }
}
