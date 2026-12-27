<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Standard set operators for query expressions.
 *
 * @api
 */
enum SetOperator: string
{
    case Union     = 'UNION';
    case Intersect = 'INTERSECT';
    case Except    = 'EXCEPT';
}
