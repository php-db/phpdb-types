<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\Literal as ArgumentLiteral;
use PhpDb\Sql\Argument\QualifiedIdentifier;
use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Combine;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\JoinType;
use PhpDb\Sql\Literal\TypedLiteral;
use PhpDb\Sql\Platform\AbstractPlatform;
use PhpDb\Sql\Platform\Capabilities;
use PhpDb\Sql\Platform\Platform;
use PhpDb\Sql\Platform\SqlFeature;
use PhpDb\Sql\Predicate\Between;
use PhpDb\Sql\Predicate\Exists;
use PhpDb\Sql\Predicate\In;
use PhpDb\Sql\Predicate\IsNotNull;
use PhpDb\Sql\Predicate\IsNull;
use PhpDb\Sql\Predicate\Like;
use PhpDb\Sql\Predicate\NotBetween;
use PhpDb\Sql\Predicate\NotIn;
use PhpDb\Sql\Predicate\NotLike;
use PhpDb\Sql\Predicate\Operator;
use PhpDb\Sql\Predicate\PredicateSet;
use PhpDb\Sql\Quantifier;
use PhpDb\Sql\Select;
use PhpDb\Sql\SetOperator;
use PhpDb\Sql\TableIdentifier;
use PhpDb\Sql\TrustedSql;
use PhpDb\Sql\Type\IntervalQualifier;
use PhpDb\Sql\Value as ValueType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SortDirection;

use function array_map;
use function sprintf;

#[CoversClass(AbstractPlatform::class)]
#[CoversClass(Combine::class)]
#[CoversClass(JoinType::class)]
#[CoversClass(Platform::class)]
#[CoversClass(Quantifier::class)]
#[CoversClass(SetOperator::class)]
final class PlatformTest extends TestCase
{
    #[Test]
    public function itCompilesASelectWithBoundParameters(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->columns(['id', 'display_name' => 'name'])
                ->from('users')
                ->where(['status' => 'active']),
        );

        static::assertSame(
            'SELECT "id", "name" AS "display_name" FROM "users" WHERE "status" = ?',
            $compiled->getSql(),
        );
        $values = $compiled->getParameterContainer()->toArray();
        static::assertCount(1, $values);
        static::assertSame('active', $values[0]->getValue());
    }

    #[Test]
    public function itCompilesCrossJoinWithoutAnOnCondition(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()->from('a')->join('b', null, JoinType::Cross),
        );

        static::assertSame('SELECT * FROM "a" CROSS JOIN "b"', $compiled->getSql());
    }

    #[Test]
    public function itCompilesDistinctJoinsGroupingAndHavingInClauseOrder(): void
    {
        $joinOn = new Operator(
            new QualifiedIdentifier(new Identifier('orders'), new Identifier('user_id')),
            '=',
            new QualifiedIdentifier(new Identifier('users'), new Identifier('id')),
        );

        $compiled = $this->platform()->compile(
            Select::create()
                ->quantifier(Quantifier::Distinct)
                ->columns(['id', 'display_name' => 'name'])
                ->from('users')
                ->join('orders', $joinOn, JoinType::Left)
                ->where(['status' => 'active'])
                ->group([new QualifiedIdentifier(new Identifier('users'), new Identifier('id')), 'name'])
                ->having(['total' => 10])
                ->order(['name' => SortDirection::Ascending]),
        );

        static::assertSame(
            'SELECT DISTINCT "id", "name" AS "display_name" FROM "users" '
                . 'LEFT OUTER JOIN "orders" ON "orders"."user_id" = "users"."id" '
                . 'WHERE "status" = ? GROUP BY "users"."id", "name" HAVING "total" = ? '
                . 'ORDER BY "name" ASC',
            $compiled->getSql(),
        );

        $values = array_map(
            static fn(Value $value): mixed => $value->getValue(),
            $compiled->getParameterContainer()->toArray(),
        );
        static::assertSame(['active', 10], $values);
    }

    #[Test]
    public function itCompilesEveryExplicitJoinType(): void
    {
        $on = new Operator(new Identifier('a.id'), '=', new Identifier('b.id'));

        foreach ([
            JoinType::Inner->value     => 'INNER JOIN',
            JoinType::Left->value      => 'LEFT OUTER JOIN',
            JoinType::Right->value     => 'RIGHT OUTER JOIN',
            JoinType::FullOuter->value => 'FULL OUTER JOIN',
        ] as $typeValue => $keyword) {
            $type     = JoinType::from($typeValue);
            $compiled = $this->platform()->compile(
                Select::create()->from('a')->join('b', $on, $type),
            );

            static::assertSame(
                "SELECT * FROM \"a\" {$keyword} \"b\" ON \"a.id\" = \"b.id\"",
                $compiled->getSql(),
            );
        }
    }

    #[Test]
    public function itCompilesSetOperationsAndPreservesNestedGrouping(): void
    {
        $a = Select::create()->columns(['id'])->from('a');
        $b = Select::create()->columns(['id'])->from('b');
        $c = Select::create()->columns(['id'])->from('c');

        $all = $this->platform()->compile($a->combine($b, SetOperator::Union, Quantifier::All));
        static::assertSame(
            'SELECT "id" FROM "a" UNION ALL SELECT "id" FROM "b"',
            $all->getSql(),
        );

        $nested = $this->platform()->compile(
            $a->combine($b, SetOperator::Union)->combine($c, SetOperator::Intersect),
        );
        static::assertSame(
            '(SELECT "id" FROM "a" UNION SELECT "id" FROM "b") INTERSECT SELECT "id" FROM "c"',
            $nested->getSql(),
        );

        $except = $this->platform()->compile($a->combine($b, SetOperator::Except));
        static::assertSame(
            'SELECT "id" FROM "a" EXCEPT SELECT "id" FROM "b"',
            $except->getSql(),
        );
    }

    #[Test]
    public function itDelegatesPlaceholderTokensToTheDriverPlatform(): void
    {
        $platform = new NumberedPlatform($this->capabilities());
        $compiled = $platform->compile(
            Select::create()->from('users')->where(['a' => 1, 'b' => 2]),
        );

        static::assertSame('SELECT * FROM "users" WHERE "a" = $1 AND "b" = $2', $compiled->getSql());
    }

    #[Test]
    public function itEmitsTrustedSqlFragmentsVerbatim(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->columns([
                    TrustedSql::expression('COUNT(*)'),
                    TrustedSql::literal('DEFAULT'),
                ])
                ->from('t'),
        );

        static::assertSame('SELECT COUNT(*), DEFAULT FROM "t"', $compiled->getSql());
    }

    #[Test]
    public function itEnforcesThePlatformParameterLimitDuringCompilation(): void
    {
        $platform = new Platform(new Capabilities(
            features: [],
            maxParameters: 1,
        ));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter count (2) exceeds the platform maximum of 1.');

        $platform->compile(Select::create()->from('users')->where(['a' => 1, 'b' => 2]));
    }

    #[Test]
    public function itOrdersWithTheGlobalSortDirectionEnumAndLowersLimitOffsetToStandardClauses(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->columns(['name'])
                ->from('users')
                ->order(['name' => SortDirection::Descending])
                ->offset(20)
                ->limit(10),
        );

        static::assertSame(
            'SELECT "name" FROM "users" ORDER BY "name" DESC OFFSET 20 ROWS FETCH FIRST 10 ROWS ONLY',
            $compiled->getSql(),
        );
    }

    #[Test]
    public function itQuotesIdentifiersWholeAndDoublesEmbeddedQuoteCharacters(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()->columns(['we"ird', 'schema.table', 'a b'])->from('we"ird'),
        );

        static::assertSame('SELECT "we""ird", "schema.table", "a b" FROM "we""ird"', $compiled->getSql());
    }

    #[Test]
    public function itRejectsALiteralTypeThatCannotBeRendered(): void
    {
        $type = new UnsupportedType();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf(
            'Type "%s" cannot be rendered as a typed literal.',
            $type::class,
        ));

        $this->platform()->compile(
            Select::create()
                ->columns([TypedLiteral::fromSql($type)])
                ->from('t'),
        );
    }

    #[Test]
    public function itRejectsNonIntegerLiteralLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A limit or offset literal must be a non-negative integer value.');

        $this->platform()->compile(
            Select::create()->from('users')->limit(ArgumentLiteral::fromValidatedNumeric('1.5')),
        );
    }

    #[Test]
    public function itRendersArrayPredicatesAsOperatorsNullChecksAndParameterLists(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->from('users')
                ->where([
                    'a'  => 1,
                    'b'  => 'x',
                    'c'  => null,
                    'id' => [10, 20, 30],
                ]),
        );

        static::assertSame(
            'SELECT * FROM "users" WHERE "a" = ? AND "b" = ? AND "c" IS NULL AND "id" IN (?, ?, ?)',
            $compiled->getSql(),
        );
        static::assertSame(
            [1, 'x', 10, 20, 30],
            array_map(
                static fn(Value $value): mixed => $value->getValue(),
                $compiled->getParameterContainer()->toArray(),
            ),
        );
    }

    #[Test]
    public function itRendersEveryPredicateNode(): void
    {
        $age  = new Identifier('age');
        $name = new Identifier('name');

        $cases = [
            [new Operator($age, '>=', new Value(18)), '"age" >= ?'],
            [new In($age, [new Value(1), new Value(2)]), '"age" IN (?, ?)'],
            [new NotIn($age, [new Value(1)]), '"age" NOT IN (?)'],
            [new Between($age, new Value(18), new Value(65)), '"age" BETWEEN ? AND ?'],
            [new NotBetween($age, new Value(18), new Value(65)), '"age" NOT BETWEEN ? AND ?'],
            [new Like($name, new Value('%a%')), '"name" LIKE ?'],
            [new Like($name, new Value('%a%'), new Value('!')), '"name" LIKE ? ESCAPE ?'],
            [new NotLike($name, new Value('%a%')), '"name" NOT LIKE ?'],
            [new IsNull($age), '"age" IS NULL'],
            [new IsNotNull($age), '"age" IS NOT NULL'],
        ];

        foreach ($cases as [$predicate, $expected]) {
            $compiled = $this->platform()->compile(Select::create()->from('users')->where($predicate));

            static::assertSame("SELECT * FROM \"users\" WHERE {$expected}", $compiled->getSql());
        }
    }

    #[Test]
    public function itRendersEveryTypedLiteralInStandardForm(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->columns([
                    TypedLiteral::fromSql(new ValueType\Character(
                        value: 'ABCD',
                        length: 4,
                    )),
                    TypedLiteral::fromSql(new ValueType\Varchar(
                        value: "O'Brien",
                        length: 7,
                    )),
                    TypedLiteral::fromSql(new ValueType\Bit(
                        value: 'A',
                        length: 4,
                    )),
                    TypedLiteral::fromSql(new ValueType\BitVarying(
                        value: '1A2F',
                        length: 16,
                    )),
                    TypedLiteral::fromSql(new ValueType\Numeric(
                        value: '12.50',
                        digits: 5,
                        scale: 2,
                    )),
                    TypedLiteral::fromSql(new ValueType\Decimal(
                        value: '12.50',
                        digits: 5,
                        scale: 2,
                    )),
                    TypedLiteral::fromSql(new ValueType\Integer(
                        value: '42',
                    )),
                    TypedLiteral::fromSql(new ValueType\SmallInteger(
                        value: '7',
                    )),
                    TypedLiteral::fromSql(new ValueType\Floating(
                        value: '1e3',
                    )),
                    TypedLiteral::fromSql(new ValueType\Real(
                        value: '1.5',
                    )),
                    TypedLiteral::fromSql(new ValueType\DoublePrecision(
                        value: '2.5',
                    )),
                    TypedLiteral::fromSql(null),
                    TypedLiteral::fromSql(new ValueType\Date(
                        value: '2026-12-26',
                    )),
                    TypedLiteral::fromSql(new ValueType\Time(
                        value: '12:30:00',
                    )),
                    TypedLiteral::fromSql(new ValueType\Time(
                        value: '12:30:00.123+00:00',
                        precision: 3,
                        withTimeZone: true,
                    )),
                    TypedLiteral::fromSql(new ValueType\Timestamp(
                        value: '2026-12-26 12:30:00',
                    )),
                    TypedLiteral::fromSql(new ValueType\Timestamp(
                        value: '2026-12-26 12:30:00+00:00',
                        precision: 6,
                        withTimeZone: true,
                    )),
                    TypedLiteral::fromSql(new ValueType\Interval(
                        value: '1-2',
                        qualifier: IntervalQualifier::YearToMonth,
                    )),
                    TypedLiteral::fromSql(new ValueType\Interval(
                        value: '90',
                        qualifier: IntervalQualifier::Day,
                        leadingPrecision: 3,
                    )),
                    TypedLiteral::fromSql(new ValueType\Interval(
                        value: '1 02:03:04.5',
                        qualifier: IntervalQualifier::DayToSecond,
                        leadingPrecision: 2,
                        fractionalPrecision: 6,
                    )),
                ])
                ->from('t'),
        );

        static::assertSame(
            'SELECT \'ABCD\', \'O\'\'Brien\', X\'A\', X\'1A2F\', 12.50, 12.50, 42, 7, 1e3, '
                . '1.5, 2.5, NULL, DATE \'2026-12-26\', TIME \'12:30:00\', '
                . 'TIME WITH TIME ZONE \'12:30:00.123+00:00\', '
                . 'TIMESTAMP \'2026-12-26 12:30:00\', '
                . 'TIMESTAMP WITH TIME ZONE \'2026-12-26 12:30:00+00:00\', '
                . 'INTERVAL \'1-2\' YEAR TO MONTH, INTERVAL \'90\' DAY(3), '
                . 'INTERVAL \'1 02:03:04.5\' DAY(2) TO SECOND(6) FROM "t"',
            $compiled->getSql(),
        );
    }

    #[Test]
    public function itRendersNestedPredicateSetsWithParenthesesAndExistsSubqueries(): void
    {
        $subquery = Select::create()
            ->columns([TrustedSql::expression('1')])
            ->from('orders')
            ->where([
                new Operator(
                    new QualifiedIdentifier(new Identifier('orders'), new Identifier('user_id')),
                    '=',
                    new QualifiedIdentifier(new Identifier('users'), new Identifier('id')),
                ),
            ]);

        $set = PredicateSet::or(
            new IsNull(new Identifier('a')),
            PredicateSet::and(new IsNotNull(new Identifier('b')), new Exists($subquery)),
        );

        $compiled = $this->platform()->compile(Select::create()->from('users')->where($set));

        static::assertSame(
            'SELECT * FROM "users" WHERE "a" IS NULL OR ("b" IS NOT NULL AND EXISTS '
                . '(SELECT 1 FROM "orders" WHERE "orders"."user_id" = "users"."id"))',
            $compiled->getSql(),
        );
    }

    #[Test]
    public function itRendersQualifiedIdentifiersFromExplicitParts(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->columns([
                    new QualifiedIdentifier(new Identifier('users'), new Identifier('id')),
                ])
                ->from('users'),
        );

        static::assertSame('SELECT "users"."id" FROM "users"', $compiled->getSql());
    }

    #[Test]
    public function itRendersSchemaAwareTableIdentifiers(): void
    {
        $table = new TableIdentifier(
            table: 'users',
            schema: 'app',
            prefix: 'pre',
            separator: '_',
        );
        $compiled = $this->platform()->compile(Select::create()->from($table));

        static::assertSame('SELECT * FROM "app"."pre_users"', $compiled->getSql());
    }

    #[Test]
    public function itRendersTheClosedBuilderLiteralValues(): void
    {
        $compiled = $this->platform()->compile(
            Select::create()
                ->columns([
                    ArgumentLiteral::fromInt(5),
                    ArgumentLiteral::fromBool(true),
                    ArgumentLiteral::fromBool(false),
                    ArgumentLiteral::fromNull(),
                    ArgumentLiteral::fromValidatedNumeric('3.14'),
                ])
                ->from('t'),
        );

        static::assertSame('SELECT 5, TRUE, FALSE, NULL, 3.14 FROM "t"', $compiled->getSql());
    }

    #[Test]
    public function itSelectsTheWildcardWhenNoColumnsAreGiven(): void
    {
        $compiled = $this->platform()->compile(Select::create()->from('logs'));

        static::assertSame('SELECT * FROM "logs"', $compiled->getSql());
    }

    private function capabilities(): Capabilities
    {
        return new Capabilities(
            features: SqlFeature::cases(),
            maxParameters: 65_535,
        );
    }

    private function platform(): Platform
    {
        return new Platform($this->capabilities());
    }
}
