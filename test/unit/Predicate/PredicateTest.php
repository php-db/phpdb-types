<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Predicate;

use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Predicate\Between;
use PhpDb\Sql\Predicate\In;
use PhpDb\Sql\Predicate\NotBetween;
use PhpDb\Sql\Predicate\NotIn;
use PhpDb\Sql\Predicate\Operator;
use PhpDb\Sql\Predicate\PredicateSet;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Operator::class)]
#[CoversClass(In::class)]
#[CoversClass(NotIn::class)]
#[CoversClass(Between::class)]
#[CoversClass(NotBetween::class)]
#[CoversClass(PredicateSet::class)]
final class PredicateTest extends TestCase
{
    #[Test]
    public function itCombinesPredicatesWithAndOrCombinators(): void
    {
        $left = new Operator(
            left: new Identifier(
                name: 'a',
            ),
            operator: '=',
            right: new Value(
                value: 1,
            ),
        );
        $right = new Operator(
            left: new Identifier(
                name: 'b',
            ),
            operator: '<',
            right: new Value(
                value: 2,
            ),
        );
        $and = PredicateSet::and($left, $right);
        $or  = PredicateSet::or($left, $right);

        static::assertSame('AND', $and->getCombinator());
        static::assertSame([$left, $right], $and->getPredicates());
        static::assertSame('OR', $or->getCombinator());
    }

    #[Test]
    public function itKeepsBetweenEndpoints(): void
    {
        $low = new Value(
            value: 18,
        );
        $high = new Value(
            value: 65,
        );
        $between = new Between(
            left: new Identifier(
                name: 'age',
            ),
            low: $low,
            high: $high,
        );
        $notBetween = new NotBetween(
            left: new Identifier(
                name: 'age',
            ),
            low: $low,
            high: $high,
        );

        static::assertSame($low, $between->getLow());
        static::assertSame($high, $between->getHigh());
        static::assertSame($low, $notBetween->getLow());
        static::assertSame($high, $notBetween->getHigh());
    }

    #[Test]
    public function itRejectsAnEmptyPredicateSet(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PredicateSet::and();
    }

    #[Test]
    public function itRejectsEmptyInLists(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A predicate set or IN list requires at least one entry.');

        new In(
            left: new Identifier(
                name: 'id',
            ),
            values: [],
        );
    }

    #[Test]
    public function itRejectsOperatorsOutsideTheClosedSymbolList(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Operator "= 1 OR 1 =" is not a supported comparison operator.');

        new Operator(
            left: new Identifier(
                name: 'a',
            ),
            operator: '= 1 OR 1 =',
            right: new Value(
                value: 'x',
            ),
        );
    }

    #[Test]
    public function itRejectsRawStringsInsideInLists(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new NotIn(
            left: new Identifier(
                name: 'id',
            ),
            values: ['1) OR (1=1'],
        );
    }
}
