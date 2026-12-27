<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

use Closure;
use Override;
use PhpDb\Sql\Argument\Placeholder;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\ParameterContainer;
use PhpDb\Sql\ParameterContainerInterface;

use function array_key_exists;
use function array_values;
use function count;
use function sprintf;

/**
 * Per-compilation state. Parameters are collected during emission in placeholder order, never
 * carried on AST nodes, so a rewrite that reorders or duplicates nodes cannot desynchronise
 * placeholder positions from values.
 *
 * @api
 * @mago-expect lint:cyclomatic-complexity
 */
final class CompileContext implements CompileContextInterface
{
    /**
     * @var Closure(int): string
     */
    private readonly Closure $placeholderFormatter;

    /**
     * @var list<Value>
     */
    private array $parameters = [];

    /**
     * @var list<Value>
     */
    private array $positionalBindings;

    /**
     * @var array<string, Value>
     */
    private array $namedBindings;

    /**
     * @var array<int, true>
     */
    private array $consumedOrdinals = [];

    /**
     * @var array<string, true>
     */
    private array $consumedNames = [];

    private int $emittedPlaceholders = 0;

    /**
     * @param int $maxParameters platform placeholder limit from {@see CapabilitiesInterface::maxParameters()}
     * @param callable(int): string $placeholderFormatter receives the one-based slot position and
     *        returns the platform placeholder token
     * @param list<Value> $positionalBindings values for `?` markers in ordinal order
     * @param array<string, Value> $namedBindings values for `:name` markers keyed by name
     */
    public function __construct(
        private readonly int $maxParameters,
        callable $placeholderFormatter,
        array $positionalBindings = [],
        array $namedBindings = [],
    ) {
        if ($maxParameters < 1) {
            throw InvalidArgumentException::forInvalidMaxParameters(
                maxParameters: $maxParameters,
            );
        }

        $this->placeholderFormatter = Closure::fromCallable($placeholderFormatter);
        $this->positionalBindings   = array_values($positionalBindings);
        $this->namedBindings        = $namedBindings;
    }

    /**
     * Collects a bound runtime value as the next parameter.
     */
    #[Override]
    public function addParameter(Value $value): void
    {
        $this->parameters[] = $value;

        if ($this->maxParameters < count($this->parameters)) {
            throw InvalidArgumentException::forParameterLimitExceeded(
                count: count($this->parameters),
                maxParameters: $this->maxParameters,
            );
        }
    }

    /**
     * Resolves a parsed placeholder marker against the bound values, collects the bound value, and
     * returns the platform placeholder token. Repeated named markers each consume a slot.
     */
    #[Override]
    public function bindPlaceholder(ExpressionInterface $placeholder): string
    {
        if (! $placeholder instanceof Placeholder) {
            throw InvalidArgumentException::forUnsupportedNode(
                nodeClass: $placeholder::class,
            );
        }

        $value = $this->bindingFor(
            placeholder: $placeholder,
        );

        return $this->placeholderFor(
            value: $value,
        );
    }

    /**
     * Allocates the next platform placeholder slot and returns its token.
     */
    #[Override]
    public function nextPlaceholder(): string
    {
        $this->emittedPlaceholders++;

        if ($this->maxParameters < $this->emittedPlaceholders) {
            throw InvalidArgumentException::forParameterLimitExceeded(
                count: $this->emittedPlaceholders,
                maxParameters: $this->maxParameters,
            );
        }

        return ($this->placeholderFormatter)($this->emittedPlaceholders);
    }

    /**
     * Produces the final positional parameter container. Asserts that the number of emitted
     * placeholders equals the number of collected parameters and that every provided binding was
     * used.
     */
    #[Override]
    public function parameterContainer(): ParameterContainerInterface
    {
        if (count($this->parameters) !== $this->emittedPlaceholders) {
            throw InvalidArgumentException::forPlaceholderCountMismatch(
                emitted: $this->emittedPlaceholders,
                collected: count($this->parameters),
            );
        }

        $this->assertBindingsConsumed();

        return new ParameterContainer(...$this->parameters);
    }

    /**
     * Emits the placeholder token for a bound value and collects the value in the same step.
     */
    #[Override]
    public function placeholderFor(Value $value): string
    {
        $this->addParameter(
            value: $value,
        );

        return $this->nextPlaceholder();
    }

    private function assertBindingsConsumed(): void
    {
        foreach ($this->positionalBindings as $ordinal => $_) {
            if (! array_key_exists($ordinal, $this->consumedOrdinals)) {
                throw InvalidArgumentException::forExtraBinding(
                    binding: sprintf('?%d', $ordinal + 1),
                );
            }
        }

        foreach ($this->namedBindings as $name => $_) {
            if (! array_key_exists($name, $this->consumedNames)) {
                throw InvalidArgumentException::forExtraBinding(
                    binding: sprintf(':%s', $name),
                );
            }
        }
    }

    private function bindingFor(Placeholder $placeholder): Value
    {
        if ($placeholder->isNamed()) {
            return $this->namedBindingFor(
                placeholder: $placeholder,
            );
        }

        return $this->positionalBindingFor(
            placeholder: $placeholder,
        );
    }

    private function namedBindingFor(Placeholder $placeholder): Value
    {
        $name  = $placeholder->getName() ?? '';
        $value = $this->namedBindings[$name] ?? null;

        if (! $value instanceof Value) {
            throw InvalidArgumentException::forMissingBinding(
                placeholder: $placeholder->describe(),
            );
        }

        $this->consumedNames[$name] = true;

        return $value;
    }

    private function positionalBindingFor(Placeholder $placeholder): Value
    {
        $ordinal = $placeholder->getOrdinal() ?? 0;
        $value   = $this->positionalBindings[$ordinal] ?? null;

        if (! $value instanceof Value) {
            throw InvalidArgumentException::forMissingBinding(
                placeholder: $placeholder->describe(),
            );
        }

        $this->consumedOrdinals[$ordinal] = true;

        return $value;
    }
}
