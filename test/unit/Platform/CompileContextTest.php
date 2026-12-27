<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use PhpDb\Sql\Argument\Placeholder;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Platform\CompileContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompileContext::class)]
final class CompileContextTest extends TestCase
{
    #[Test]
    public function itAllowsAddingAParameterAndAllocatingAPlaceholderAsSeparateSteps(): void
    {
        $context = $this->context();
        $value   = new Value(
            value: 'x',
        );

        $context->addParameter(
            value: $value,
        );

        static::assertSame('?', $context->nextPlaceholder());
        static::assertSame([$value], $context->parameterContainer()->toArray());
    }

    #[Test]
    public function itAssertsThatEmittedPlaceholdersMatchCollectedParameters(): void
    {
        $context = $this->context();
        $context->addParameter(
            value: new Value(
                value: 'x',
            ),
        );
        $context->nextPlaceholder();
        $context->nextPlaceholder();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Emitted placeholder count (2) does not match collected parameter count (1).');

        $context->parameterContainer();
    }

    #[Test]
    public function itCollectsParametersInEmissionOrder(): void
    {
        $context = $this->context();
        $first   = new Value(
            value: 'first',
        );
        $second = new Value(
            value: 'second',
        );

        static::assertSame('?', $context->placeholderFor(
            value: $first,
        ));
        static::assertSame('?', $context->placeholderFor(
            value: $second,
        ));
        static::assertSame([$first, $second], $context->parameterContainer()->toArray());
    }

    #[Test]
    public function itDelegatesPlaceholderTokensToThePlatformFormatter(): void
    {
        $positions = [];
        $context   = new CompileContext(
            maxParameters: 10,
            placeholderFormatter: static function (int $position) use (&$positions): string {
                $positions[] = $position;

                return "\${$position}";
            },
        );

        static::assertSame('$1', $context->placeholderFor(
            value: new Value(
                value: 'a',
            ),
        ));
        static::assertSame('$2', $context->placeholderFor(
            value: new Value(
                value: 'b',
            ),
        ));
        static::assertSame([1, 2], $positions);
    }

    #[Test]
    public function itEnforcesTheParameterLimitWhenAllocatingPlaceholders(): void
    {
        $context = $this->context(
            maxParameters: 1,
        );
        $context->nextPlaceholder();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter count (2) exceeds the platform maximum of 1.');

        $context->nextPlaceholder();
    }

    #[Test]
    public function itEnforcesTheParameterLimitWhenCollectingParameters(): void
    {
        $context = $this->context(
            maxParameters: 2,
        );
        $context->addParameter(
            value: new Value(
                value: 1,
            ),
        );
        $context->addParameter(
            value: new Value(
                value: 2,
            ),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter count (3) exceeds the platform maximum of 2.');

        $context->addParameter(
            value: new Value(
                value: 3,
            ),
        );
    }

    #[Test]
    public function itRejectsAMissingNamedBinding(): void
    {
        $context = $this->context();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No value is bound to placeholder ":status".');

        $context->bindPlaceholder(
            placeholder: Placeholder::named(
                name: 'status',
            ),
        );
    }

    #[Test]
    public function itRejectsAMissingPositionalBinding(): void
    {
        $context = $this->context(
            positionalBindings: [new Value(
                value: 'only',
            )],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No value is bound to placeholder "?2".');

        $context->bindPlaceholder(
            placeholder: Placeholder::positional(
                ordinal: 1,
            ),
        );
    }

    #[Test]
    public function itRejectsAnExtraNamedBinding(): void
    {
        $context = $this->context(
            namedBindings: [
                'used'  => new Value(
                    value: 1,
                ),
                'spare' => new Value(
                    value: 2,
                ),
            ],
        );
        $context->bindPlaceholder(
            placeholder: Placeholder::named(
                name: 'used',
            ),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Binding ":spare" does not match any placeholder.');

        $context->parameterContainer();
    }

    #[Test]
    public function itRejectsAnExtraPositionalBinding(): void
    {
        $context = $this->context(
            positionalBindings: [
                new Value(
                    value: 'used',
                ),
                new Value(
                    value: 'spare',
                ),
            ],
        );
        $context->bindPlaceholder(
            placeholder: Placeholder::positional(
                ordinal: 0,
            ),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Binding "?2" does not match any placeholder.');

        $context->parameterContainer();
    }

    #[Test]
    public function itRejectsANonPositiveParameterLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Maximum parameter count must be positive; 0 given.');

        $this->context(
            maxParameters: 0,
        );
    }

    #[Test]
    public function itResolvesPositionalPlaceholdersByOrdinal(): void
    {
        $first = new Value(
            value: 'first',
        );
        $second = new Value(
            value: 'second',
        );
        $context = $this->context(
            positionalBindings: [$first, $second],
        );

        static::assertSame('?', $context->bindPlaceholder(
            placeholder: Placeholder::positional(
                ordinal: 1,
            ),
        ));
        static::assertSame('?', $context->bindPlaceholder(
            placeholder: Placeholder::positional(
                ordinal: 0,
            ),
        ));
        static::assertSame([$second, $first], $context->parameterContainer()->toArray());
    }

    #[Test]
    public function itResolvesRepeatedNamedPlaceholdersIntoOneSlotPerOccurrence(): void
    {
        $status = new Value(
            value: 'active',
        );
        $limit = new Value(
            value: 5,
        );
        $context = $this->context(
            namedBindings: ['status' => $status, 'limit' => $limit],
        );

        static::assertSame('?', $context->bindPlaceholder(
            placeholder: Placeholder::named(
                name: 'status',
            ),
        ));
        static::assertSame('?', $context->bindPlaceholder(
            placeholder: Placeholder::named(
                name: 'status',
            ),
        ));
        static::assertSame('?', $context->bindPlaceholder(
            placeholder: Placeholder::named(
                name: 'limit',
            ),
        ));
        static::assertSame([$status, $status, $limit], $context->parameterContainer()->toArray());
    }

    /**
     * @param list<Value> $positionalBindings
     * @param array<string, Value> $namedBindings
     */
    private function context(
        int $maxParameters = 100,
        array $positionalBindings = [],
        array $namedBindings = [],
    ): CompileContext {
        return new CompileContext(
            maxParameters: $maxParameters,
            placeholderFormatter: static fn(int $_position): string => '?',
            positionalBindings: $positionalBindings,
            namedBindings: $namedBindings,
        );
    }
}
