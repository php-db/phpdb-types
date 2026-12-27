<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Schema;

use PhpDb\SchemaInterface;

enum EmptySchema: string implements SchemaInterface
{
    case Session = '';
}
