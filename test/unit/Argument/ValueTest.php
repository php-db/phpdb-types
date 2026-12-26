<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Argument;

use DateTimeImmutable;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\ParameterType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Value::class)]
final class ValueTest extends TestCase
{
    #[Test]
    public function itCarriesAnExplicitParameterType(): void
    {
        $value = new Value(
            value: new DateTimeImmutable('2026-12-26 12:00:00'),
            type: ParameterType::DateTime,
        );

        static::assertInstanceOf(DateTimeImmutable::class, $value->value);
        static::assertSame(ParameterType::DateTime, $value->type);
    }

    #[Test]
    public function itEncapsulatesArbitraryRuntimeValuesWithoutExposingSql(): void
    {
        $object       = new stdClass();
        $object->name = 'payload';

        $values = [
            new Value('SELECT 1; DROP TABLE users'),
            new Value($object),
            new Value("O'Brien"),
        ];

        static::assertSame('SELECT 1; DROP TABLE users', $values[0]->value);
        static::assertNull($values[0]->type);
        static::assertSame($object, $values[1]->value);
        static::assertSame("O'Brien", $values[2]->value);
    }
}
