<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\Exception\InvalidArgumentException;

use function array_values;
use function count;

/**
 * A conjunction or disjunction of predicates.
 *
 * @api
 */
final readonly class PredicateSet implements PredicateInterface
{
    public const string AND = 'AND';

    public const string OR = 'OR';

    /**
     * @var list<PredicateInterface>
     */
    private array $predicates;

    private function __construct(
        private string $combinator,
        PredicateInterface ...$predicates,
    ) {
        if (0 === count($predicates)) {
            throw InvalidArgumentException::forEmptyPredicateSet();
        }

        $this->predicates = array_values($predicates);
    }

    public static function and(PredicateInterface ...$predicates): PredicateInterface
    {
        return new self(self::AND, ...$predicates);
    }

    public static function or(PredicateInterface ...$predicates): PredicateInterface
    {
        return new self(self::OR, ...$predicates);
    }

    public function getCombinator(): string
    {
        return $this->combinator;
    }

    /**
     * @return list<PredicateInterface>
     */
    public function getPredicates(): array
    {
        return $this->predicates;
    }
}
