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
        private int $startLine,
        private int $startColumn,
        private int $endLine,
        private int $endColumn,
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

    public function getEndColumn(): int
    {
        return $this->endColumn;
    }

    public function getEndLine(): int
    {
        return $this->endLine;
    }

    public function getStartColumn(): int
    {
        return $this->startColumn;
    }

    public function getStartLine(): int
    {
        return $this->startLine;
    }
}
