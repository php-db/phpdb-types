<?php

declare(strict_types=1);

namespace PhpDb\Sql\Predicate;

use PhpDb\Sql\ExpressionInterface;

/**
 * Marker for boolean predicate nodes.
 *
 * @api
 */
interface PredicateInterface extends ExpressionInterface {}
