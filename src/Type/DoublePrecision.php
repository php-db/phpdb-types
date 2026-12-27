<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\TypeInterface;

/**
 * Approximate numeric with implementation-defined precision: SQL `DOUBLE PRECISION`.
 *
 * @api
 */
final readonly class DoublePrecision implements TypeInterface {}
