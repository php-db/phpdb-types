<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * @api
 */
enum ParameterType
{
    case String;

    case Integer;

    case Float;

    case Boolean;

    case Binary;

    case Date;

    case DateTime;

    case Time;

    case LargeObject;
}
