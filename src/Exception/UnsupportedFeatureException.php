<?php

declare(strict_types=1);

namespace PhpDb\Sql\Exception;

use Override;
use PhpDb\Sql\Platform\SqlFeature;
use PhpDb\Sql\SourceSpan;

use function sprintf;

/**
 * @api
 */
final class UnsupportedFeatureException extends RuntimeException implements UnsupportedFeatureExceptionInterface
{
    private function __construct(
        string $message,
        private readonly SqlFeature $feature,
        private readonly ?SourceSpan $span,
        private readonly ?string $platformName,
    ) {
        parent::__construct($message);
    }

    public static function forUnsupportedFeature(
        SqlFeature $feature,
        ?SourceSpan $span = null,
        ?string $platformName = null,
    ): UnsupportedFeatureExceptionInterface {
        $message = null === $platformName
            ? sprintf('SQL feature "%s" is not supported.', $feature->value)
            : sprintf('SQL feature "%s" is not supported by platform "%s".', $feature->value, $platformName);

        if ($span instanceof SourceSpan) {
            $message .= sprintf(
                ' At line %d, column %d.',
                $span->getStartLine(),
                $span->getStartColumn(),
            );
        }

        return new self(
            message: $message,
            feature: $feature,
            span: $span,
            platformName: $platformName,
        );
    }

    #[Override]
    public function getFeature(): SqlFeature
    {
        return $this->feature;
    }

    #[Override]
    public function getPlatformName(): ?string
    {
        return $this->platformName;
    }

    #[Override]
    public function getSourceSpan(): ?SourceSpan
    {
        return $this->span;
    }
}
