<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Type;

use PhpDb\Sql\KeywordInterface;
use PhpDb\Sql\ModifierInterface;
use PhpDb\Sql\QualifierInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Stringable;

use function implode;

#[CoversNothing]
final class KeywordModifierQualifierTest extends TestCase
{
    #[Test]
    public function itCombinesAKeywordWithAnAttributeDependentModifier(): void
    {
        $withTimeZone = new ExampleTimeType(
            withTimeZone: true,
        );

        static::assertInstanceOf(KeywordInterface::class, $withTimeZone);
        static::assertInstanceOf(ModifierInterface::class, $withTimeZone);
        static::assertInstanceOf(Stringable::class, $withTimeZone);
        static::assertSame('TIME', $withTimeZone->keyword);
        static::assertNull($withTimeZone->alias);
        static::assertSame('TIME', (string) $withTimeZone);
        static::assertSame('TIME WITH TIME ZONE', $withTimeZone->modifier);
        static::assertSame('TIME WITH TIME ZONE', $this->renderType(
            type: $withTimeZone,
        ));
    }

    #[Test]
    public function itCombinesAKeywordWithAQualifier(): void
    {
        $interval = new ExampleIntervalType(
            qualifier: 'DAY TO SECOND',
        );

        static::assertInstanceOf(KeywordInterface::class, $interval);
        static::assertInstanceOf(QualifierInterface::class, $interval);
        static::assertSame('INTERVAL', (string) $interval);
        static::assertSame('DAY TO SECOND', $interval->qualifier);
        static::assertSame('INTERVAL DAY TO SECOND', $this->renderType(
            type: $interval,
        ));
    }

    #[Test]
    public function itExposesTheAliasAndOmitsANullQualifier(): void
    {
        $integer  = new ExampleIntegerType();
        $interval = new ExampleIntervalType();

        static::assertSame('INTEGER', $integer->keyword);
        static::assertSame('INT', $integer->alias);
        static::assertSame('INTEGER', (string) $integer);
        static::assertNull($interval->qualifier);
        static::assertSame('INTERVAL', $this->renderType(
            type: $interval,
        ));
    }

    #[Test]
    public function itOmitsAnAbsentModifierWhileKeepingTheKeyword(): void
    {
        $plain = new ExampleTimeType();

        static::assertNull($plain->modifier);
        static::assertSame('TIME', (string) $plain);
        static::assertSame('TIME', $this->renderType(
            type: $plain,
        ));
    }

    private function renderType(KeywordInterface $type): string
    {
        if ($type instanceof ModifierInterface) {
            $modifier = $type->modifier;

            if (null !== $modifier) {
                return $modifier;
            }
        }

        $parts = [(string) $type];

        if ($type instanceof QualifierInterface) {
            $qualifier = $type->qualifier;

            if (null !== $qualifier) {
                $parts[] = $qualifier;
            }
        }

        return implode(' ', $parts);
    }
}
