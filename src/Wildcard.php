<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * The bare `*` wildcard. It is the only wildcard shorthand the builder accepts.
 *
 * @api
 */
final readonly class Wildcard implements ExpressionInterface {}
