<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Expression;
use PhpDb\Sql\Literal;
use PhpDb\Sql\TrustedSql;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[CoversClass(TrustedSql::class)]
#[CoversClass(Expression::class)]
#[CoversClass(Literal::class)]
final class TrustedSqlTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function blankFragments(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => ["  \n\t"];
    }

    #[Test]
    public function itIsTheExplicitFactoryForRawSqlNodes(): void
    {
        static::assertSame(
            'COUNT(*)',
            TrustedSql::expression(
                sql: 'COUNT(*)',
            )->getSql(),
        );
        static::assertSame(
            'DEFAULT',
            TrustedSql::literal(
                sql: 'DEFAULT',
            )->getSql(),
        );
    }

    #[Test]
    #[DataProvider('blankFragments')]
    public function itRejectsBlankFragments(string $sql): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Trusted SQL fragment must not be empty.');

        TrustedSql::expression(
            sql: $sql,
        );
    }

    #[Test]
    public function rawNodeConstructorsAreNotPublic(): void
    {
        static::assertTrue((new ReflectionMethod(Expression::class, '__construct'))->isPrivate());
        static::assertTrue((new ReflectionMethod(Literal::class, '__construct'))->isPrivate());
    }
}
