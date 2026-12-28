<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use Override;
use PhpDb\Sql\KeywordInterface;
use PhpDb\Sql\ModifierInterface;

final class ExampleTimeType implements KeywordInterface, ModifierInterface
{
    public private(set) string $keyword = 'TIME' {
        get => $this->keyword;
    }

    public private(set) ?string $alias = null {
        get => $this->alias;
    }

    public ?string $modifier {
        get => $this->withTimeZone ? "{$this->keyword} WITH TIME ZONE" : null;
    }

    public function __construct(
        private bool $withTimeZone = false,
    ) {}

    #[Override]
    public function __toString(): string
    {
        return $this->keyword;
    }
}
