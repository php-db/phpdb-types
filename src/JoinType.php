<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Standard join operators rendered by the platform.
 *
 * @api
 */
enum JoinType: string
{
    case Inner     = 'INNER JOIN';
    case Left      = 'LEFT OUTER JOIN';
    case Right     = 'RIGHT OUTER JOIN';
    case FullOuter = 'FULL OUTER JOIN';
    case Cross     = 'CROSS JOIN';
}
