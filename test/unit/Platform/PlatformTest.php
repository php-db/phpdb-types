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
use PhpDb\Sql\Predicate\PredicateInterface;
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
            sqlObject: Select::create()
                ->columns(
                    columns: ['id', 'display_name' => 'name'],
                )
                ->from(
                    table: 'users',
                )
                ->where(
                    predicate: ['status' => 'active'],
                ),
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
            sqlObject: Select::create()
                ->from(
                    table: 'a',
                )
                ->join(
                    table: 'b',
                    on: null,
                    type: JoinType::Cross,
                ),
        );

        static::assertSame('SELECT * FROM "a" CROSS JOIN "b"', $compiled->getSql());
    }

    #[Test]
    public function itCompilesDistinctJoinsGroupingAndHavingInClauseOrder(): void
    {
        $joinOn = new Operator(
            left: new QualifiedIdentifier(new Identifier(
                name: 'orders',
            ), new Identifier(
                name: 'user_id',
            )),
            operator: '=',
            right: new QualifiedIdentifier(new Identifier(
                name: 'users',
            ), new Identifier(
                name: 'id',
            )),
        );

        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->quantifier(
                    quantifier: Quantifier::Distinct,
                )
                ->columns(
                    columns: ['id', 'display_name' => 'name'],
                )
                ->from(
                    table: 'users',
                )
                ->join(
                    table: 'orders',
                    on: $joinOn,
                    type: JoinType::Left,
                )
                ->where(
                    predicate: ['status' => 'active'],
                )
                ->group(
                    group: [
                        new QualifiedIdentifier(new Identifier(
                            name: 'users',
                        ), new Identifier(
                            name: 'id',
                        )),
                        'name',
                    ],
                )
                ->having(
                    predicate: ['total' => 10],
                )
                ->order(
                    order: ['name' => SortDirection::Ascending],
                ),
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
        $on = new Operator(
            left: new Identifier(
                name: 'a.id',
            ),
            operator: '=',
            right: new Identifier(
                name: 'b.id',
            ),
        );

        foreach ([
            JoinType::Inner->value     => 'INNER JOIN',
            JoinType::Left->value      => 'LEFT OUTER JOIN',
            JoinType::Right->value     => 'RIGHT OUTER JOIN',
            JoinType::FullOuter->value => 'FULL OUTER JOIN',
        ] as $typeValue => $keyword) {
            $type     = JoinType::from($typeValue);
            $compiled = $this->platform()->compile(
                sqlObject: Select::create()
                    ->from(
                        table: 'a',
                    )
                    ->join(
                        table: 'b',
                        on: $on,
                        type: $type,
                    ),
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
        $a = Select::create()
            ->columns(
                columns: ['id'],
            )
            ->from(
                table: 'a',
            );
        $b = Select::create()
            ->columns(
                columns: ['id'],
            )
            ->from(
                table: 'b',
            );
        $c = Select::create()
            ->columns(
                columns: ['id'],
            )
            ->from(
                table: 'c',
            );

        $all = $this->platform()->compile(
            sqlObject: $a->combine(
                select: $b,
                operator: SetOperator::Union,
                quantifier: Quantifier::All,
            ),
        );
        static::assertSame(
            'SELECT "id" FROM "a" UNION ALL SELECT "id" FROM "b"',
            $all->getSql(),
        );

        $nested = $this->platform()->compile(
            sqlObject: $a->combine(
                select: $b,
                operator: SetOperator::Union,
            )->combine(
                select: $c,
                operator: SetOperator::Intersect,
            ),
        );
        static::assertSame(
            '(SELECT "id" FROM "a" UNION SELECT "id" FROM "b") INTERSECT SELECT "id" FROM "c"',
            $nested->getSql(),
        );

        $except = $this->platform()->compile(
            sqlObject: $a->combine(
                select: $b,
                operator: SetOperator::Except,
            ),
        );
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
            sqlObject: Select::create()
                ->from(
                    table: 'users',
                )
                ->where(
                    predicate: ['a' => 1, 'b' => 2],
                ),
        );

        static::assertSame('SELECT * FROM "users" WHERE "a" = $1 AND "b" = $2', $compiled->getSql());
    }

    #[Test]
    public function itEmitsTrustedSqlFragmentsVerbatim(): void
    {
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->columns(
                    columns: [
                        TrustedSql::expression(
                            sql: 'COUNT(*)',
                        ),
                        TrustedSql::literal(
                            sql: 'DEFAULT',
                        ),
                    ],
                )
                ->from(
                    table: 't',
                ),
        );

        static::assertSame('SELECT COUNT(*), DEFAULT FROM "t"', $compiled->getSql());
    }

    #[Test]
    public function itEnforcesThePlatformParameterLimitDuringCompilation(): void
    {
        $platform = new Platform(
            capabilities: new Capabilities(
                features: [],
                maxParameters: 1,
            ),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter count (2) exceeds the platform maximum of 1.');

        $platform->compile(
            sqlObject: Select::create()
                ->from(
                    table: 'users',
                )
                ->where(
                    predicate: ['a' => 1, 'b' => 2],
                ),
        );
    }

    #[Test]
    public function itOrdersWithTheGlobalSortDirectionEnumAndLowersLimitOffsetToStandardClauses(): void
    {
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->columns(
                    columns: ['name'],
                )
                ->from(
                    table: 'users',
                )
                ->order(
                    order: ['name' => SortDirection::Descending],
                )
                ->offset(
                    offset: 20,
                )
                ->limit(
                    limit: 10,
                ),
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
            sqlObject: Select::create()
                ->columns(
                    columns: ['we"ird', 'schema.table', 'a b'],
                )
                ->from(
                    table: 'we"ird',
                ),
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
            sqlObject: Select::create()
                ->columns(
                    columns: [TypedLiteral::fromSql(
                        value: $type,
                    )],
                )
                ->from(
                    table: 't',
                ),
        );
    }

    #[Test]
    public function itRejectsNonIntegerLiteralLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A limit or offset literal must be a non-negative integer value.');

        $this->platform()->compile(
            sqlObject: Select::create()
                ->from(
                    table: 'users',
                )
                ->limit(
                    limit: ArgumentLiteral::fromValidatedNumeric(
                        digits: '1.5',
                    ),
                ),
        );
    }

    #[Test]
    public function itRendersArrayPredicatesAsOperatorsNullChecksAndParameterLists(): void
    {
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->from(
                    table: 'users',
                )
                ->where(
                    predicate: [
                        'a'  => 1,
                        'b'  => 'x',
                        'c'  => null,
                        'id' => [10, 20, 30],
                    ],
                ),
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
        foreach ($this->predicateCases() as [$predicate, $expected]) {
            $compiled = $this->platform()->compile(
                sqlObject: Select::create()
                    ->from(
                        table: 'users',
                    )
                    ->where(
                        predicate: $predicate,
                    ),
            );

            static::assertSame("SELECT * FROM \"users\" WHERE {$expected}", $compiled->getSql());
        }
    }

    #[Test]
    public function itRendersEveryTypedLiteralInStandardForm(): void
    {
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->columns(
                    columns: [
                        ...$this->scalarTypedLiterals(),
                        ...$this->temporalTypedLiterals(),
                    ],
                )
                ->from(
                    table: 't',
                ),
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
            ->columns(
                columns: [TrustedSql::expression(
                    sql: '1',
                )],
            )
            ->from(
                table: 'orders',
            )
            ->where(
                predicate: [
                    new Operator(
                        left: new QualifiedIdentifier(new Identifier(
                            name: 'orders',
                        ), new Identifier(
                            name: 'user_id',
                        )),
                        operator: '=',
                        right: new QualifiedIdentifier(new Identifier(
                            name: 'users',
                        ), new Identifier(
                            name: 'id',
                        )),
                    ),
                ],
            );

        $set = PredicateSet::or(
            new IsNull(
                left: new Identifier(
                    name: 'a',
                ),
            ),
            PredicateSet::and(new IsNotNull(
                left: new Identifier(
                    name: 'b',
                ),
            ), new Exists(
                subquery: $subquery,
            )),
        );

        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->from(
                    table: 'users',
                )
                ->where(
                    predicate: $set,
                ),
        );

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
            sqlObject: Select::create()
                ->columns(
                    columns: [
                        new QualifiedIdentifier(new Identifier(
                            name: 'users',
                        ), new Identifier(
                            name: 'id',
                        )),
                    ],
                )
                ->from(
                    table: 'users',
                ),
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
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()->from(
                table: $table,
            ),
        );

        static::assertSame('SELECT * FROM "app"."pre_users"', $compiled->getSql());
    }

    #[Test]
    public function itRendersTheClosedBuilderLiteralValues(): void
    {
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()
                ->columns(
                    columns: [
                        ArgumentLiteral::fromInt(
                            value: 5,
                        ),
                        ArgumentLiteral::fromBool(
                            value: true,
                        ),
                        ArgumentLiteral::fromBool(
                            value: false,
                        ),
                        ArgumentLiteral::fromNull(),
                        ArgumentLiteral::fromValidatedNumeric(
                            digits: '3.14',
                        ),
                    ],
                )
                ->from(
                    table: 't',
                ),
        );

        static::assertSame('SELECT 5, TRUE, FALSE, NULL, 3.14 FROM "t"', $compiled->getSql());
    }

    #[Test]
    public function itSelectsTheWildcardWhenNoColumnsAreGiven(): void
    {
        $compiled = $this->platform()->compile(
            sqlObject: Select::create()->from(
                table: 'logs',
            ),
        );

        static::assertSame('SELECT * FROM "logs"', $compiled->getSql());
    }

    private function capabilities(): Capabilities
    {
        return new Capabilities(
            features: SqlFeature::cases(),
            maxParameters: 65_535,
        );
    }

    /**
     * @return list<array{0: PredicateInterface, 1: string}>
     */
    private function comparisonPredicateCases(): array
    {
        $age = new Identifier(
            name: 'age',
        );

        return [
            [
                new Operator(
                    left: $age,
                    operator: '>=',
                    right: new Value(
                        value: 18,
                    ),
                ),
                '"age" >= ?',
            ],
            [
                new In(
                    left: $age,
                    values: [
                        new Value(
                            value: 1,
                        ),
                        new Value(
                            value: 2,
                        ),
                    ],
                ),
                '"age" IN (?, ?)',
            ],
            [
                new NotIn(
                    left: $age,
                    values: [
                        new Value(
                            value: 1,
                        ),
                    ],
                ),
                '"age" NOT IN (?)',
            ],
            [
                new Between(
                    left: $age,
                    low: new Value(
                        value: 18,
                    ),
                    high: new Value(
                        value: 65,
                    ),
                ),
                '"age" BETWEEN ? AND ?',
            ],
            [
                new NotBetween(
                    left: $age,
                    low: new Value(
                        value: 18,
                    ),
                    high: new Value(
                        value: 65,
                    ),
                ),
                '"age" NOT BETWEEN ? AND ?',
            ],
        ];
    }

    /**
     * @return list<array{0: PredicateInterface, 1: string}>
     */
    private function matchingPredicateCases(): array
    {
        $age = new Identifier(
            name: 'age',
        );
        $name = new Identifier(
            name: 'name',
        );

        return [
            [
                new Like(
                    left: $name,
                    pattern: new Value(
                        value: '%a%',
                    ),
                ),
                '"name" LIKE ?',
            ],
            [
                new Like(
                    left: $name,
                    pattern: new Value(
                        value: '%a%',
                    ),
                    escape: new Value(
                        value: '!',
                    ),
                ),
                '"name" LIKE ? ESCAPE ?',
            ],
            [
                new NotLike(
                    left: $name,
                    pattern: new Value(
                        value: '%a%',
                    ),
                ),
                '"name" NOT LIKE ?',
            ],
            [
                new IsNull(
                    left: $age,
                ),
                '"age" IS NULL',
            ],
            [
                new IsNotNull(
                    left: $age,
                ),
                '"age" IS NOT NULL',
            ],
        ];
    }

    private function platform(): Platform
    {
        return new Platform(
            capabilities: $this->capabilities(),
        );
    }

    /**
     * @return list<array{0: PredicateInterface, 1: string}>
     */
    private function predicateCases(): array
    {
        return [
            ...$this->comparisonPredicateCases(),
            ...$this->matchingPredicateCases(),
        ];
    }

    /**
     * @return list<TypedLiteral>
     */
    private function scalarTypedLiterals(): array
    {
        return [
            TypedLiteral::fromSql(
                value: new ValueType\Character(
                    value: 'ABCD',
                    length: 4,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Varchar(
                    value: "O'Brien",
                    length: 7,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Bit(
                    value: 'A',
                    length: 4,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\BitVarying(
                    value: '1A2F',
                    length: 16,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Numeric(
                    value: '12.50',
                    digits: 5,
                    scale: 2,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Decimal(
                    value: '12.50',
                    digits: 5,
                    scale: 2,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Integer(
                    value: '42',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\SmallInteger(
                    value: '7',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Floating(
                    value: '1e3',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Real(
                    value: '1.5',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\DoublePrecision(
                    value: '2.5',
                ),
            ),
            TypedLiteral::fromSql(
                value: null,
            ),
        ];
    }

    /**
     * @return list<TypedLiteral>
     */
    private function temporalTypedLiterals(): array
    {
        return [
            TypedLiteral::fromSql(
                value: new ValueType\Date(
                    value: '2026-12-26',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Time(
                    value: '12:30:00',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Time(
                    value: '12:30:00.123+00:00',
                    precision: 3,
                    withTimeZone: true,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Timestamp(
                    value: '2026-12-26 12:30:00',
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Timestamp(
                    value: '2026-12-26 12:30:00+00:00',
                    precision: 6,
                    withTimeZone: true,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Interval(
                    value: '1-2',
                    qualifier: IntervalQualifier::YearToMonth,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Interval(
                    value: '90',
                    qualifier: IntervalQualifier::Day,
                    leadingPrecision: 3,
                ),
            ),
            TypedLiteral::fromSql(
                value: new ValueType\Interval(
                    value: '1 02:03:04.5',
                    qualifier: IntervalQualifier::DayToSecond,
                    leadingPrecision: 2,
                    fractionalPrecision: 6,
                ),
            ),
        ];
    }
}
