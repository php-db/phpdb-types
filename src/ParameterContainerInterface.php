<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use Countable;
use IteratorAggregate;
use Override;
use PhpDb\Sql\Argument\Value;
use Traversable;

/**
 * Contract for the positional parameter collection in final placeholder order.
 *
 * @api
 *
 * @extends IteratorAggregate<int, Value>
 */
interface ParameterContainerInterface extends Countable, IteratorAggregate
{
    /**
     * @return Traversable<int, Value>
     */
    #[Override]
    public function getIterator(): Traversable;

    /**
     * @return list<Value>
     */
    public function toArray(): array;
}
