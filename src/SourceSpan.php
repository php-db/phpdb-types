<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use PhpDb\Sql\Exception\InvalidArgumentException;

/**
 * @api
 */
final readonly class SourceSpan
{
    public function __construct(
        public int $startLine,
        public int $startColumn,
        public int $endLine,
        public int $endColumn,
    ) {
        $startsBeforeOrigin = $startLine < 1 || $startColumn < 1;
        $endsBeforeStart =
            $endLine < $startLine
            || ($endLine === $startLine && $endColumn < $startColumn)
            || $endColumn < 1;

        if ($startsBeforeOrigin || $endsBeforeStart) {
            throw InvalidArgumentException::forInvalidSourceSpan(
                startLine: $startLine,
                startColumn: $startColumn,
                endLine: $endLine,
                endColumn: $endColumn,
            );
        }
    }
}
