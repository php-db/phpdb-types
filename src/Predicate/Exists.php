<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\SqlInterface;

/**
 * `EXISTS (subquery)`.
 *
 * @api
 */
final readonly class Exists implements PredicateInterface
{
    public function __construct(
        private SqlInterface $subquery,
    ) {}

    public function getSubquery(): SqlInterface
    {
        return $this->subquery;
    }
}
