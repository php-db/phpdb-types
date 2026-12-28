<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Value;

use Error;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Value\Varchar;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

#[CoversClass(Varchar::class)]
final class ValueHookTest extends TestCase
{
    #[Test]
    public function aSubclassHookCanValidateThePayload(): void
    {
        $value = new VarcharWithMaxBytes(
            value: 'abc',
        );
        static::assertSame('abc', $value->value);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Literal value must be a string of at most 3 bytes; 4 bytes given.');

        new VarcharWithMaxBytes(
            value: 'abcd',
        );
    }

    #[Test]
    public function itRejectsExternalWritesThroughProtectedSet(): void
    {
        $value = new Varchar(
            value: 'abc',
        );
        $property = new ReflectionProperty(Varchar::class, 'value');

        static::assertTrue($property->isProtectedSet());

        $this->expectException(Error::class);

        $value->value = 'xyz';
    }
}
