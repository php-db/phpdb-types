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
        $value   = new Value('x');

        $context->addParameter($value);

        static::assertSame('?', $context->nextPlaceholder());
        static::assertSame([$value], $context->parameterContainer()->toArray());
    }

    #[Test]
    public function itAssertsThatEmittedPlaceholdersMatchCollectedParameters(): void
    {
        $context = $this->context();
        $context->addParameter(new Value('x'));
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
        $first   = new Value('first');
        $second  = new Value('second');

        static::assertSame('?', $context->placeholderFor($first));
        static::assertSame('?', $context->placeholderFor($second));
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

        static::assertSame('$1', $context->placeholderFor(new Value('a')));
        static::assertSame('$2', $context->placeholderFor(new Value('b')));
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
        $context->addParameter(new Value(1));
        $context->addParameter(new Value(2));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter count (3) exceeds the platform maximum of 2.');

        $context->addParameter(new Value(3));
    }

    #[Test]
    public function itRejectsAMissingNamedBinding(): void
    {
        $context = $this->context();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No value is bound to placeholder ":status".');

        $context->bindPlaceholder(Placeholder::named('status'));
    }

    #[Test]
    public function itRejectsAMissingPositionalBinding(): void
    {
        $context = $this->context(
            positionalBindings: [new Value('only')],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No value is bound to placeholder "?2".');

        $context->bindPlaceholder(Placeholder::positional(1));
    }

    #[Test]
    public function itRejectsAnExtraNamedBinding(): void
    {
        $context = $this->context(
            namedBindings: ['used' => new Value(1), 'spare' => new Value(2)],
        );
        $context->bindPlaceholder(Placeholder::named('used'));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Binding ":spare" does not match any placeholder.');

        $context->parameterContainer();
    }

    #[Test]
    public function itRejectsAnExtraPositionalBinding(): void
    {
        $context = $this->context(
            positionalBindings: [new Value('used'), new Value('spare')],
        );
        $context->bindPlaceholder(Placeholder::positional(0));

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
        $first   = new Value('first');
        $second  = new Value('second');
        $context = $this->context(
            positionalBindings: [$first, $second],
        );

        static::assertSame('?', $context->bindPlaceholder(Placeholder::positional(1)));
        static::assertSame('?', $context->bindPlaceholder(Placeholder::positional(0)));
        static::assertSame([$second, $first], $context->parameterContainer()->toArray());
    }

    #[Test]
    public function itResolvesRepeatedNamedPlaceholdersIntoOneSlotPerOccurrence(): void
    {
        $status  = new Value('active');
        $limit   = new Value(5);
        $context = $this->context(
            namedBindings: ['status' => $status, 'limit' => $limit],
        );

        static::assertSame('?', $context->bindPlaceholder(Placeholder::named('status')));
        static::assertSame('?', $context->bindPlaceholder(Placeholder::named('status')));
        static::assertSame('?', $context->bindPlaceholder(Placeholder::named('limit')));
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
