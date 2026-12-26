<?php

declare(strict_types=1);

namespace PhpDb\Sql;

/**
 * @api
 */
final readonly class CompiledStatement
{
    public function __construct(
        private string $sql,
        private ParameterContainer $parameterContainer,
    ) {}

    public function getParameterContainer(): ParameterContainer
    {
        return $this->parameterContainer;
    }

    public function getSql(): string
    {
        return $this->sql;
    }
}
