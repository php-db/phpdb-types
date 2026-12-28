<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use Override;
use PhpDb\Sql\KeywordInterface;

final class ExampleIntegerType implements KeywordInterface
{
    public private(set) string $keyword = 'INTEGER' {
        get => $this->keyword;
    }

    public private(set) ?string $alias = 'INT' {
        get => $this->alias;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->keyword;
    }
}
