<?php

declare(strict_types=1);

namespace PhpDb\Sql\Type;

use Override;
use PhpDb\Sql\KeywordInterface;
use PhpDb\Sql\TypeInterface;

/**
 * Variable-length character string type identity: SQL keyword `VARCHAR`.
 *
 * Concrete value and column declarations extend this class and add the attributes that apply to
 * their role.
 *
 * @api
 */
abstract class AbstractVarchar implements KeywordInterface, TypeInterface
{
    public private(set) string $keyword = 'VARCHAR' {
        get => $this->keyword;
    }

    public private(set) ?string $alias = null {
        get => $this->alias;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->keyword;
    }
}
