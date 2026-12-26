<?php

declare(strict_types=1);

namespace PhpDb\Sql\Exception;

use InvalidArgumentException as BaseInvalidArgumentException;
use PhpDb\Sql\SourceSpan;

use function sprintf;

/**
 * @api
 */
final class InvalidArgumentException extends BaseInvalidArgumentException implements ExceptionInterface
{
    public static function forInvalidMaxParameters(int $maxParameters): self
    {
        return new self(sprintf('Maximum parameter count must be positive; %d given.', $maxParameters));
    }

    public static function forInvalidPlacement(string $position, string $nodeClass, ?SourceSpan $span = null): self
    {
        $message = sprintf('Node "%s" is not allowed in "%s" position.', $nodeClass, $position);

        if ($span instanceof SourceSpan) {
            $message .= sprintf(
                ' At line %d, column %d.',
                $span->startLine,
                $span->startColumn,
            );
        }

        return new self($message);
    }

    public static function forInvalidServerVersion(string $version): self
    {
        return new self(sprintf('Invalid server version "%s"; expected major.minor.patch.', $version));
    }

    public static function forInvalidSourceSpan(
        int $startLine,
        int $startColumn,
        int $endLine,
        int $endColumn,
    ): self {
        return new self(sprintf(
            'Invalid source span from line %d, column %d to line %d, column %d.',
            $startLine,
            $startColumn,
            $endLine,
            $endColumn,
        ));
    }

    public static function forPlaceholderCountMismatch(int $emitted, int $collected): self
    {
        return new self(sprintf(
            'Emitted placeholder count (%d) does not match collected parameter count (%d).',
            $emitted,
            $collected,
        ));
    }
}
