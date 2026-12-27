<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Argument;

use DateTimeImmutable;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Type\Timestamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Value::class)]
final class ValueTest extends TestCase
{
    #[Test]
    public function itCarriesAnOptionalTypeDescriptor(): void
    {
        $type = new Timestamp(
            precision: 6,
            withTimeZone: true,
        );
        $value = new Value(
            value: new DateTimeImmutable('2026-12-26 12:00:00'),
            type: $type,
        );

        static::assertInstanceOf(DateTimeImmutable::class, $value->getValue());
        static::assertSame($type, $value->getType());
    }

    #[Test]
    public function itEncapsulatesArbitraryRuntimeValuesWithoutExposingSql(): void
    {
        $object       = new stdClass();
        $object->name = 'payload';

        $values = [
            new Value(
                value: 'SELECT 1; DROP TABLE users',
            ),
            new Value(
                value: $object,
            ),
            new Value(
                value: "O'Brien",
            ),
        ];

        static::assertSame('SELECT 1; DROP TABLE users', $values[0]->getValue());
        static::assertNull($values[0]->getType());
        static::assertSame($object, $values[1]->getValue());
        static::assertSame("O'Brien", $values[2]->getValue());
    }
}
