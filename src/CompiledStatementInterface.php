<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * Contract for a compiled statement: platform SQL text with placeholders plus the positional
 * parameter container. It is pure data, not a server-side prepared statement.
 *
 * @api
 */
interface CompiledStatementInterface
{
    public function getParameterContainer(): ParameterContainerInterface;

    public function getSql(): string;
}
