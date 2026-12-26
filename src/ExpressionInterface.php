<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Marker for nodes that produce a value: identifiers, placeholders, bound values, literals, raw
 * trusted expressions, and predicates.
 *
 * @api
 */
interface ExpressionInterface extends SqlInterface {}
