<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Override;
use PhpDb\Sql\Exception\InvalidArgumentException;

use function array_values;
use function in_array;

/**
 * @api
 */
final readonly class Capabilities implements CapabilitiesInterface
{
    /**
     * @var list<SqlFeature>
     */
    private array $features;

    /**
     * @param list<SqlFeature> $features
     */
    public function __construct(
        array $features,
        private int $maxParameters,
    ) {
        if ($maxParameters < 1) {
            throw InvalidArgumentException::forInvalidMaxParameters($maxParameters);
        }

        $this->features = array_values($features);
    }

    #[Override]
    public function maxParameters(): int
    {
        return $this->maxParameters;
    }

    #[Override]
    public function supports(SqlFeature $feature): bool
    {
        return SqlFeature::CORE === $feature
            || in_array(
                needle: $feature,
                haystack: $this->features,
                strict: true,
            );
    }
}
