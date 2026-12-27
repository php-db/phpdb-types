<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a SQL data type descriptor.
 *
 * A type names a SQL data type and its declaration attributes: length, precision, scale, time
 * zone, or interval qualifier. It is dialect-neutral; platforms render the spelling for their
 * target. Columns, CAST targets, typed literals, and parameter binding hints refer to this
 * contract, not to a separate type vocabulary per role.
 *
 * @api
 */
interface TypeInterface {}
