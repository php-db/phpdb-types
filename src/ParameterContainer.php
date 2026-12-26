<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use ArrayIterator;
use Override;
use PhpDb\Sql\Argument\Value;
use Traversable;

use function array_values;
use function count;

/**
 * @api
 */
final readonly class ParameterContainer implements ParameterContainerInterface
{
    /**
     * @var list<Value>
     */
    private array $values;

    public function __construct(Value ...$values)
    {
        $this->values = array_values($values);
    }

    #[Override]
    public function count(): int
    {
        return count($this->values);
    }

    /**
     * @return Traversable<int, Value>
     */
    #[Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->values);
    }

    /**
     * @return list<Value>
     */
    #[Override]
    public function toArray(): array
    {
        return $this->values;
    }
}
