<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Schema;

use PhpDb\SchemaInterface;

enum DefaultSchema: string implements SchemaInterface
{
    case Session = 'session';
}
