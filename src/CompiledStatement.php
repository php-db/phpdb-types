<?php

declare(strict_types=1);

namespace PhpDb\Sql;

use Override;

/**
 * @api
 */
final readonly class CompiledStatement implements CompiledStatementInterface
{
    public function __construct(
        private string $sql,
        private ParameterContainerInterface $parameterContainer,
    ) {}

    #[Override]
    public function getParameterContainer(): ParameterContainerInterface
    {
        return $this->parameterContainer;
    }

    #[Override]
    public function getSql(): string
    {
        return $this->sql;
    }
}
