<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Schema;

use PhpDb\SchemaInterface;

enum NamedSchema: string implements SchemaInterface
{
    public const string NAME = 'app';

    case Session = 'session';
}
