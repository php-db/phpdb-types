<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Row quantifier for SELECT and set operators.
 *
 * @api
 */
enum Quantifier: string
{
    case All      = 'ALL';
    case Distinct = 'DISTINCT';
}
