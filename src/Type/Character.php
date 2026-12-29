<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use PhpDb\Sql\TypeInterface;

/**
 * Fixed-length character string type identity: SQL `CHARACTER` / `CHAR`.
 *
 * @api
 */
class Character implements TypeInterface {}
