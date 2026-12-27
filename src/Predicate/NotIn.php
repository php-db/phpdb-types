<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

use function count;
use function get_debug_type;

/**
 * `left NOT IN (value, ...)` with one expression per element.
 *
 * @api
 */
final readonly class NotIn implements PredicateInterface
{
    /**
     * @var list<ExpressionInterface>
     */
    private array $values;

    /**
     * @param array<array-key, mixed> $values
     */
    public function __construct(
        private ExpressionInterface $left,
        array $values,
    ) {
        if (0 === count($values)) {
            throw InvalidArgumentException::forEmptyPredicateSet();
        }

        $nodes = [];

        foreach ($values as $value) {
            if (! $value instanceof ExpressionInterface) {
                throw InvalidArgumentException::forUnsupportedPredicateValue(
                    type: get_debug_type($value),
                );
            }

            $nodes[] = $value;
        }

        $this->values = $nodes;
    }

    public function getLeft(): ExpressionInterface
    {
        return $this->left;
    }

    /**
     * @return list<ExpressionInterface>
     */
    public function getValues(): array
    {
        return $this->values;
    }
}
