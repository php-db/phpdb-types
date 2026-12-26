<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\Literal;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Predicate\In;
use PhpDb\Sql\Predicate\IsNull;
use PhpDb\Sql\Predicate\Operator;
use PhpDb\Sql\Predicate\PredicateSet;
use PhpDb\Sql\Select;
use PhpDb\Sql\TrustedSql;
use PhpDb\Sql\Wildcard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SortDirection;

#[CoversClass(Select::class)]
final class SelectTest extends TestCase
{
    #[Test]
    public function itAcceptsAValidatedNumericLiteralLimit(): void
    {
        static::assertSame(
            '10',
            Select::create()->limit(Literal::fromValidatedNumeric('10'))->fetchFirst?->count->getValue(),
        );
    }

    #[Test]
    public function itAcceptsOrderEntriesKeyedByColumnWithASortDirection(): void
    {
        $select = Select::create()->order([
            'name'       => SortDirection::Ascending,
            'created_at' => SortDirection::Descending,
            new Identifier('id'),
            'email',
        ]);

        static::assertCount(4, $select->order);
        static::assertSame(SortDirection::Ascending, $select->order[0]['direction']);
        static::assertSame(SortDirection::Descending, $select->order[1]['direction']);
        static::assertNull($select->order[2]['direction']);
        static::assertSame('email', $select->order[3]['expression']->getName());
    }

    #[Test]
    public function itCombinesRepeatedWhereCallsWithAnd(): void
    {
        $first  = Select::create()->where(['a' => 1]);
        $second = $first->where(['b' => 2]);

        static::assertInstanceOf(Operator::class, $first->where);
        static::assertInstanceOf(PredicateSet::class, $second->where);
        static::assertSame('AND', $second->where->getCombinator());
        static::assertCount(2, $second->where->getPredicates());
    }

    #[Test]
    public function itLowersLimitAndOffsetToStandardClauses(): void
    {
        $select = Select::create()->limit(10)->offset(20);

        static::assertSame(10, $select->fetchFirst?->count);
        static::assertSame(20, $select->offset?->count);
    }

    #[Test]
    public function itRejectsColumnsThatAreNeitherStringsNorExpressionNodes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Column of type "int" is not supported');

        Select::create()->columns([42]);
    }

    #[Test]
    public function itRejectsNegativeOffsets(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Offset must not be negative; -1 given.');

        Select::create()->offset(-1);
    }

    #[Test]
    public function itRejectsNonPositiveLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('FETCH FIRST expects an integer greater than zero; 0 given.');

        Select::create()->limit(0);
    }

    #[Test]
    public function itRejectsPositionalStringPredicates(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Select::create()->where(['1=1']);
    }

    #[Test]
    public function itRejectsStringSortDirections(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Order entries must be expression nodes or identifier strings mapped to a SortDirection case.',
        );

        Select::create()->order(['name' => 'DESC']);
    }

    #[Test]
    public function itReturnsANewInstanceFromEveryFluentCall(): void
    {
        $base        = Select::create();
        $withColumns = $base->columns(['id']);
        $withFrom    = $withColumns->from('users');
        $withWhere   = $withFrom->where(['status' => 'active']);

        static::assertNotSame($base, $withColumns);
        static::assertSame([], $base->columns);
        static::assertNull($base->from);
        static::assertNull($withFrom->where);
        static::assertInstanceOf(Operator::class, $withWhere->where);
    }

    #[Test]
    public function itTreatsAStringKeyAsTheColumnAliasAndPlainStringsAsWholeIdentifiers(): void
    {
        $select = Select::create()->columns([
            'id',
            'display' => 'name',
            'total'   => TrustedSql::expression('COUNT(*)'),
            '*',
        ]);

        static::assertSame('id', $select->columns[0]['expression']->getName());
        static::assertNull($select->columns[0]['alias']);
        static::assertSame('name', $select->columns[1]['expression']->getName());
        static::assertSame('display', $select->columns[1]['alias']);
        static::assertSame('total', $select->columns[2]['alias']);
        static::assertInstanceOf(Wildcard::class, $select->columns[3]['expression']);
    }

    #[Test]
    public function itWrapsArrayPredicateValuesAsParametersAndNullsAsIsNull(): void
    {
        $select = Select::create()->where(['status' => 'active', 'deleted_at' => null, 'id' => [1, 2]]);

        static::assertInstanceOf(PredicateSet::class, $select->where);
        $predicates = $select->where->getPredicates();

        static::assertInstanceOf(Operator::class, $predicates[0]);
        static::assertInstanceOf(Value::class, $predicates[0]->getRight());
        static::assertInstanceOf(IsNull::class, $predicates[1]);
        static::assertInstanceOf(In::class, $predicates[2]);
    }
}
