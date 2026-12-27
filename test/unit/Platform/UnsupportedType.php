<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use PhpDb\Sql\TypeInterface;

/**
 * Test-only type descriptor that the core platform does not render.
 */
final readonly class UnsupportedType implements TypeInterface {}
