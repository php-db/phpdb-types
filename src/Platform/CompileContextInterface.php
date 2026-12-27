<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\ParameterContainerInterface;

/**
 * Contract for per-compilation parameter and placeholder state.
 *
 * @api
 */
interface CompileContextInterface
{
    public function addParameter(Value $value): void;

    public function bindPlaceholder(ExpressionInterface $placeholder): string;

    public function nextPlaceholder(): string;

    public function parameterContainer(): ParameterContainerInterface;

    public function placeholderFor(Value $value): string;
}
