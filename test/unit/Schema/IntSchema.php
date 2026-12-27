<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Schema;

use PhpDb\SchemaInterface;

enum IntSchema: int implements SchemaInterface
{
    case Session = 1;
}
