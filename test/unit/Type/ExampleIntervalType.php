<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use Override;
use PhpDb\Sql\KeywordInterface;
use PhpDb\Sql\QualifierInterface;

final class ExampleIntervalType implements KeywordInterface, QualifierInterface
{
    public private(set) string $keyword = 'INTERVAL' {
        get => $this->keyword;
    }

    public private(set) ?string $alias = null {
        get => $this->alias;
    }

    public private(set) ?string $qualifier = null {
        get => $this->qualifier;
    }

    public function __construct(
        ?string $qualifier = null,
    ) {
        $this->qualifier = $qualifier;
    }

    #[Override]
    public function __toString(): string
    {
        return $this->keyword;
    }
}
