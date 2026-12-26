<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use PhpDb\Sql\Exception\InvalidArgumentException;

use function array_values;
use function in_array;

/**
 * @api
 */
final readonly class Capabilities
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

    public function maxParameters(): int
    {
        return $this->maxParameters;
    }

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
