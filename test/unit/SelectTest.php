<?php

declare(strict_types=1);

namespace PhpDbTest\Sql;

use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\Literal;
use PhpDb\Sql\Argument\QualifiedIdentifier;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Combine;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\FetchFirst;
use PhpDb\Sql\JoinType;
use PhpDb\Sql\Offset;
use PhpDb\Sql\Predicate\In;
use PhpDb\Sql\Predicate\IsNull;
use PhpDb\Sql\Predicate\Operator;
use PhpDb\Sql\Predicate\PredicateSet;
use PhpDb\Sql\Quantifier;
use PhpDb\Sql\Select;
use PhpDb\Sql\SetOperator;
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
        $fetchFirst = Select::create()
            ->limit(
                limit: Literal::fromValidatedNumeric(
                    digits: '10',
                ),
            )
            ->getFetchFirst();

        static::assertInstanceOf(FetchFirst::class, $fetchFirst);
        static::assertSame('10', $fetchFirst->getCount()->getValue());
    }

    #[Test]
    public function itAcceptsOrderEntriesKeyedByColumnWithASortDirection(): void
    {
        $select = Select::create()->order(
            order: [
                'name'       => SortDirection::Ascending,
                'created_at' => SortDirection::Descending,
                new Identifier(
                    name: 'id',
                ),
                'email',
            ],
        );

        static::assertCount(4, $select->getOrder());
        static::assertSame(SortDirection::Ascending, $select->getOrder()[0]['direction']);
        static::assertSame(SortDirection::Descending, $select->getOrder()[1]['direction']);
        static::assertNull($select->getOrder()[2]['direction']);
        static::assertSame('email', $select->getOrder()[3]['expression']->getName());
    }

    #[Test]
    public function itAppendsJoinsWithExplicitJoinTypesAndConditions(): void
    {
        $on = new Operator(
            left: new Identifier(
                name: 'orders.user_id',
            ),
            operator: '=',
            right: new Identifier(
                name: 'users.id',
            ),
        );

        $select = Select::create()
            ->from(
                table: 'users',
            )
            ->join(
                table: 'orders',
                on: $on,
                type: JoinType::Left,
            )
            ->join(
                table: 'profiles',
                on: null,
                type: JoinType::Cross,
            );

        static::assertCount(2, $select->getJoins());
        static::assertSame(JoinType::Left, $select->getJoins()[0]['type']);
        static::assertSame($on, $select->getJoins()[0]['on']);
        static::assertSame('orders', $select->getJoins()[0]['table']->getName());
        static::assertSame(JoinType::Cross, $select->getJoins()[1]['type']);
        static::assertNull($select->getJoins()[1]['on']);
    }

    #[Test]
    public function itCombinesRepeatedHavingCallsWithAnd(): void
    {
        $first = Select::create()->having(
            predicate: ['a' => 1],
        );
        $second = $first->having(
            predicate: ['b' => 2],
        );

        static::assertInstanceOf(Operator::class, $first->getHaving());
        static::assertInstanceOf(PredicateSet::class, $second->getHaving());
        static::assertSame('AND', $second->getHaving()->getCombinator());
        static::assertCount(2, $second->getHaving()->getPredicates());
    }

    #[Test]
    public function itCombinesRepeatedWhereCallsWithAnd(): void
    {
        $first = Select::create()->where(
            predicate: ['a' => 1],
        );
        $second = $first->where(
            predicate: ['b' => 2],
        );

        static::assertInstanceOf(Operator::class, $first->getWhere());
        static::assertInstanceOf(PredicateSet::class, $second->getWhere());
        static::assertSame('AND', $second->getWhere()->getCombinator());
        static::assertCount(2, $second->getWhere()->getPredicates());
    }

    #[Test]
    public function itCreatesCombineNodesForSetOperations(): void
    {
        $left = Select::create()
            ->columns(
                columns: ['id'],
            )
            ->from(
                table: 'a',
            );
        $right = Select::create()
            ->columns(
                columns: ['id'],
            )
            ->from(
                table: 'b',
            );

        $combine = $left->combine(
            select: $right,
            operator: SetOperator::Union,
            quantifier: Quantifier::All,
        );

        static::assertInstanceOf(Combine::class, $combine);
        static::assertSame($left, $combine->getLeft());
        static::assertSame($right, $combine->getRight());
        static::assertSame(SetOperator::Union, $combine->getOperator());
        static::assertSame(Quantifier::All, $combine->getQuantifier());
    }

    #[Test]
    public function itLowersLimitAndOffsetToStandardClauses(): void
    {
        $select = Select::create()
            ->limit(
                limit: 10,
            )
            ->offset(
                offset: 20,
            );
        $fetchFirst = $select->getFetchFirst();
        $offset     = $select->getOffset();

        static::assertInstanceOf(FetchFirst::class, $fetchFirst);
        static::assertInstanceOf(Offset::class, $offset);
        static::assertSame(10, $fetchFirst->getCount());
        static::assertSame(20, $offset->getCount());
    }

    #[Test]
    public function itNormalizesGroupEntriesAndAppendsRepeatedGroupCalls(): void
    {
        $qualified = new QualifiedIdentifier(new Identifier(
            name: 'users',
        ), new Identifier(
            name: 'id',
        ));

        $select = Select::create()
            ->group(
                group: ['status', $qualified],
            )
            ->group(
                group: ['created_at'],
            );

        static::assertCount(3, $select->getGroup());
        static::assertSame('status', $select->getGroup()[0]->getName());
        static::assertSame($qualified, $select->getGroup()[1]);
        static::assertSame('created_at', $select->getGroup()[2]->getName());
    }

    #[Test]
    public function itRecordsTheSelectQuantifier(): void
    {
        $select = Select::create()->quantifier(
            quantifier: Quantifier::Distinct,
        );

        static::assertSame(Quantifier::Distinct, $select->getQuantifier());
    }

    #[Test]
    public function itRejectsAJoinWithoutAnOnConditionForNonCrossJoins(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('INNER JOIN requires an ON condition.');

        Select::create()
            ->from(
                table: 'users',
            )
            ->join(
                table: 'orders',
            );
    }

    #[Test]
    public function itRejectsAnOnConditionForCrossJoins(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CROSS JOIN does not accept an ON condition.');

        Select::create()
            ->from(
                table: 'users',
            )
            ->join(
                table: 'orders',
                on: new Operator(
                    left: new Identifier(
                        name: 'a',
                    ),
                    operator: '=',
                    right: new Identifier(
                        name: 'b',
                    ),
                ),
                type: JoinType::Cross,
            );
    }

    #[Test]
    public function itRejectsColumnsThatAreNeitherStringsNorExpressionNodes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Column of type "int" is not supported');

        Select::create()->columns(
            columns: [42],
        );
    }

    #[Test]
    public function itRejectsNegativeOffsets(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Offset must not be negative; -1 given.');

        Select::create()->offset(
            offset: -1,
        );
    }

    #[Test]
    public function itRejectsNonPositiveLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('FETCH FIRST expects an integer greater than zero; 0 given.');

        Select::create()->limit(
            limit: 0,
        );
    }

    #[Test]
    public function itRejectsPositionalStringPredicates(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Select::create()->where(
            predicate: ['1=1'],
        );
    }

    #[Test]
    public function itRejectsStringSortDirections(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Order entries must be expression nodes or identifier strings mapped to a SortDirection case.',
        );

        Select::create()->order(
            order: ['name' => 'DESC'],
        );
    }

    #[Test]
    public function itRejectsUnsupportedGroupEntries(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('GROUP BY entry of type "int" is not supported');

        Select::create()->group(
            group: [42],
        );
    }

    #[Test]
    public function itReturnsANewInstanceFromEveryFluentCall(): void
    {
        $base        = Select::create();
        $withColumns = $base->columns(
            columns: ['id'],
        );
        $withFrom = $withColumns->from(
            table: 'users',
        );
        $withWhere = $withFrom->where(
            predicate: ['status' => 'active'],
        );

        static::assertNotSame($base, $withColumns);
        static::assertSame([], $base->getColumns());
        static::assertNull($base->getFrom());
        static::assertNull($withFrom->getWhere());
        static::assertInstanceOf(Operator::class, $withWhere->getWhere());
    }

    #[Test]
    public function itTreatsAStringKeyAsTheColumnAliasAndPlainStringsAsWholeIdentifiers(): void
    {
        $select = Select::create()->columns(
            columns: [
                'id',
                'display' => 'name',
                'total'   => TrustedSql::expression(
                    sql: 'COUNT(*)',
                ),
                '*',
            ],
        );

        static::assertSame('id', $select->getColumns()[0]['expression']->getName());
        static::assertNull($select->getColumns()[0]['alias']);
        static::assertSame('name', $select->getColumns()[1]['expression']->getName());
        static::assertSame('display', $select->getColumns()[1]['alias']);
        static::assertSame('total', $select->getColumns()[2]['alias']);
        static::assertInstanceOf(Wildcard::class, $select->getColumns()[3]['expression']);
    }

    #[Test]
    public function itWrapsArrayPredicateValuesAsParametersAndNullsAsIsNull(): void
    {
        $select = Select::create()->where(
            predicate: ['status' => 'active', 'deleted_at' => null, 'id' => [1, 2]],
        );

        static::assertInstanceOf(PredicateSet::class, $select->getWhere());
        $predicates = $select->getWhere()->getPredicates();

        static::assertInstanceOf(Operator::class, $predicates[0]);
        static::assertInstanceOf(Value::class, $predicates[0]->getRight());
        static::assertInstanceOf(IsNull::class, $predicates[1]);
        static::assertInstanceOf(In::class, $predicates[2]);
    }
}
