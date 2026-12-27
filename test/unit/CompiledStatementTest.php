<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\CompiledStatement;
use PhpDb\Sql\ParameterContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompiledStatement::class)]
final class CompiledStatementTest extends TestCase
{
    #[Test]
    public function itExposesSqlAndParameters(): void
    {
        $parameters = new ParameterContainer(new Value(
            value: 'value',
        ));
        $statement = new CompiledStatement(
            sql: 'SELECT ?',
            parameterContainer: $parameters,
        );

        static::assertSame('SELECT ?', $statement->getSql());
        static::assertSame($parameters, $statement->getParameterContainer());
    }
}
