# phpdb-parser Architecture

Status: Draft for discussion, R&D for phpdb 2.0
Date: 2026-12-26
Applies to: php-db 2.x and 3.x

## 1. Purpose and boundaries

This repository is R&D for phpdb 2.0: a viability prototype where the design can change direction
freely. Once the design is proven viable, the code migrates into `php-db/phpdb` on branch `2.0.x`
with git history preserved and is adapted there. During R&D the working package name is
`php-db/phpdb-parser`; the final package layout is settled at migration.

`phpdb-parser` is the SQL layer for the php-db 2.x/3.x line. The 0.6.x builder, the old decorator
platform, and `phpdb-sql92` are not carried forward. The former `PhpDb\Sql\*` classes (statements,
expressions, predicates, arguments, DDL nodes) move out of phpdb core and are redesigned here as
the AST and builder model.

The package owns:

- the lexer, parser, and AST for the supported SQL:2023 subset
- the `PhpDb\Sql\*` AST nodes and fluent construction API migrated from phpdb
- `PlatformInterface`, the compilation strategy implemented by each driver package
- `AbstractPlatform`, the standard SQL:2023 renderer shared by all platforms
- `CompiledStatement`, the SQL text and parameter container produced by compilation
- the capability model keyed by SQL feature ids

The package does not own adapters, drivers, connections, result sets, table gateways, or row
gateways. Those are retained in phpdb core with their historical names, consume `CompiledStatement`,
and are planned in section 9. ResultSet is refactored to use generators instead of hand-rolled
iterator mechanics during the 2.0 migration, while retaining `RowBufferState` and buffering
behavior.

## 2. Namespace and naming

The root namespace is `PhpDb\Sql\`.

The `PhpDb\Sql\` namespace is carried into R&D so the migration into phpdb does not rename classes.
In the 2.0 line phpdb drops its old SQL layer and the redesigned classes are the only
implementation of `PhpDb\Sql\*`; the final file and package layout is decided at migration into
the `2.0.x` branch. There is no compatibility bridge and no requirement to load 0.6.x SQL objects
in the same process. The 0.6.x and 2.0 lines are not mixed.

Historical names are retained at the root.

| Concept | Fully qualified name | Notes |
|---|---|---|
| Statements | `PhpDb\Sql\Select`, `Insert`, `Update`, `Delete`, `Combine` | migrated from phpdb, now immutable AST nodes |
| Predicates | `PhpDb\Sql\Predicate\Operator`, `In`, `Between`, `Like`, `IsNull`, ... | migrated from phpdb |
| Identifiers | `PhpDb\Sql\Argument\Identifier`, `PhpDb\Sql\TableIdentifier` | migrated from phpdb, now objects quoted by the platform |
| Bound parameters | `PhpDb\Sql\Argument\Value` | the only path for runtime values |
| Typed non-parameter literals | `PhpDb\Sql\Argument\Literal` | closed `int`, `bool`, `null`, validated numeric |
| Raw SQL | `PhpDb\Sql\Expression`, `PhpDb\Sql\Literal` | trusted factories only |
| DDL | `PhpDb\Sql\Ddl\CreateTable`, `AlterTable`, `DropTable`, `Column\*`, `Constraint\*` | migrated from phpdb |
| Platform strategy | `PhpDb\Sql\Platform\PlatformInterface` | new contract replacing the decorator platform |
| Base platform | `PhpDb\Sql\Platform\AbstractPlatform` | standard SQL:2023 renderer |
| Platform decorator | `PhpDb\Sql\Platform\PlatformDecoratorInterface` | true decorator wrapping a platform |
| Compiled output | `PhpDb\Sql\CompiledStatement` | replaces the string plus side-channel quoting of `getSqlString()` |
| Driver platform | `PhpDb\Mysql\Sql\Platform`, `PhpDb\Pgsql\Sql\Platform`, `PhpDb\Sqlite\Sql\Platform` | each driver package owns its own root namespace: `phpdb-mysql` is `PhpDb\Mysql\*`, `phpdb-pgsql` is `PhpDb\Pgsql\*`, `phpdb-sqlite` is `PhpDb\Sqlite\*` |
| Parser entry points | `PhpDb\Sql\StatementParser`, `PhpDb\Sql\ExpressionParser`, `PhpDb\Sql\Lexer` | new classes at the root |

`CompiledStatement` is deliberately not `PreparedStatement`. A prepared statement in PhpDb is the
driver-level object (`PhpDb\Adapter\Driver\StatementInterface`, `PhpDb\Adapter\Driver\Pdo\Statement`)
that wraps a server-side `PDOStatement` or `mysqli_stmt`. A compiled statement is pure data: SQL
text with placeholders plus parameters, not yet sent to a server.

## 3. Injection invariant

The design target is that SQL injection is structurally impossible through the builder and
compiler, not merely discouraged by convention.

- **SEC-001:** No public or protected API accepts a PHP value and returns SQL text. There is no
  replacement for `quoteValue()` or `quoteTrustedValue()` on the parser or platform classes.
- **SEC-002:** Every runtime value is a `PhpDb\Sql\Argument\Value` node. The emitter writes a
  placeholder for the node and appends the value to the parameter buffer. Values appear only in
  `CompiledStatement::getParameterContainer()`.
- **SEC-003:** Direct value rendering is limited to closed typed nodes in
  `PhpDb\Sql\Argument\Literal`: `int`, `bool`, `null`, and numeric literals the parser created
  from a validated numeric token. There is no string literal factory. Strings are parameters.
- **SEC-004:** Identifiers are objects. `Argument\Identifier` holds one unquoted name and the
  platform quotes it by doubling the quote character. Qualified names are built explicitly from
  parts, never by splitting a runtime string. Keyword positions (join type, order direction, nulls
  ordering, set operator) are backed enums.
- **SEC-005:** Raw SQL exists only as `PhpDb\Sql\Expression` and `PhpDb\Sql\Literal`. They are
  constructible only by the parser and an explicit trusted factory
  (`PhpDb\Sql\TrustedSql::expression()`, `TrustedSql::literal()`). Private constructors and a Mago
  guard rule forbid construction outside those namespaces.
- **SEC-006:** Parameters are collected during emission, not carried through AST rewrites. A
  rewrite that reorders or duplicates nodes cannot desynchronise placeholder order. The emitter
  asserts placeholder count equals parameter count.
- **SEC-007:** `GuardPlatform` rejects an `Argument\Value` in a position where the platform cannot
  bind a parameter and rejects constructs outside the capability set with a structured
  `UnsupportedFeatureException` carrying the SQL feature id and source span. There is no
  best-effort fallback.
- **SEC-008:** The new adapter execution path accepts `CompiledStatement` only and executes it as
  a prepared statement. Text handed to `StatementParser::parse()` is trusted to define structure
  only; passing untrusted text there is equivalent to granting SQL authorship and is documented as
  a separate trust boundary.

## 4. Pipeline and contracts

```
SQL text (trusted)  -> Lexer -> StatementParser -> AST --+
PHP builder API     -> AST ------------------------------+-> PlatformDecorator chain -> AbstractPlatform -> CompiledStatement -> Driver::prepare() -> StatementInterface
```

```php
namespace PhpDb\Sql\Platform;

use PhpDb\Sql\CompiledStatement;
use PhpDb\Sql\SqlInterface;

interface PlatformInterface
{
    public function getCapabilities(): Capabilities;

    public function compile(SqlInterface $sqlObject): CompiledStatement;
}

interface PlatformDecoratorInterface extends PlatformInterface
{
    public function setDecoratedPlatform(PlatformInterface $platform): void;
}
```

```php
namespace PhpDb\Sql;

final readonly class CompiledStatement
{
    public function __construct(
        private string $sql,
        private ParameterContainer $parameterContainer,
    ) {}

    public function getSql(): string;

    public function getParameterContainer(): ParameterContainer;
}
```

`ParameterContainer` is a parser-owned readonly positional collection of bound values. It mirrors
the historical `PhpDb\Adapter\ParameterContainer` vocabulary without making the parser depend on
the adapter package.

## 5. Platform architecture: strategy plus true decorators

`PlatformInterface` is the strategy. The platform is selected once per driver connection, and the
driver package supplies the concrete implementation.

`PlatformInterface` has no `getName()`. A platform is not identified by a string and there is no
registry keyed by platform name. The only named entry point in the architecture is a named adapter
service, described in section 7.

`PlatformDecoratorInterface` is a true decorator: it wraps another `PlatformInterface`, delegates
`getCapabilities()` and `compile()`, and applies one concern. It does not extend `Select` or any
statement class the way the 0.6.x decorators did.

Two decorators ship with the parser:

- `PhpDb\Sql\Platform\RewritePlatform`: runs an ordered list of AST-to-AST rewriters, then
  delegates to the inner platform.
- `PhpDb\Sql\Platform\GuardPlatform`: validates the rewritten AST against the capability set
  and placement rules, then delegates.

`AbstractPlatform` is the standard SQL:2023 renderer. It has one protected `process*` method per
node type, writes placeholders through a `CompileContext`, and has no value-quoting method. A
driver platform subclasses it and overrides only token-level differences: identifier quoting,
placeholder token, operator spelling, function names, type names.

```php
namespace PhpDb\Mysql\Sql;

use PhpDb\Sql\Platform\AbstractPlatform;
use PhpDb\Sql\Platform\GuardPlatform;
use PhpDb\Sql\Platform\RewritePlatform;
use PhpDb\Sql\Platform\ServerVersion;
use PhpDb\Sql\CompiledStatement;
use PhpDb\Sql\SqlInterface;

final class Platform extends AbstractPlatform
{
    public function __construct(private readonly ServerVersion $version) {}

    public function compile(SqlInterface $sqlObject): CompiledStatement
    {
        return (new GuardPlatform(
            new RewritePlatform(
                $this,
                [new FetchFirstToLimit(), new OffsetWithoutLimit()],
            ),
            Capabilities::forVersion($this->version),
        ))->compile($sqlObject);
    }
}
```

`Capabilities` answers `supports(SqlFeature $feature): bool`, where `SqlFeature` is a backed enum
whose cases carry the SQL standard feature ids (for example `F292` for `UNIQUE NULLS NOT DISTINCT`,
`T054` for `GREATEST` and `LEAST`, `T626` for `ANY_VALUE`, `T662` for underscore numeric literals).
Driver capability classes are keyed by `ServerVersion`, because support differs within a vendor
line (PostgreSQL 15 for `NULLS NOT DISTINCT`, 16 for `ANY_VALUE` and underscore literals, Oracle
12c for `FETCH FIRST`, SQL Server 2022 versus 2025 for JSON).

## 6. Driver package contract

Each driver package owns its own root namespace: `phpdb-mysql` maps to `PhpDb\Mysql\*`,
`phpdb-pgsql` maps to `PhpDb\Pgsql\*`, and `phpdb-sqlite` maps to `PhpDb\Sqlite\*`. Shared
contracts live only in `PhpDb\Sql\*`; a driver package never declares a class under another
driver's namespace.

Each driver package (`phpdb-mysql`, `phpdb-pgsql`, `phpdb-sqlite`) supplies, in its own namespace:

1. `src/Sql/Platform.php`: `PhpDb\Mysql\Sql\Platform`, `PhpDb\Pgsql\Sql\Platform`, or
   `PhpDb\Sqlite\Sql\Platform`; extends `PhpDb\Sql\Platform\AbstractPlatform`, implements the
   driver emitter overrides and composes the decorator chain.
2. `src/Sql/Capabilities.php`: `PhpDb\<Driver>\Sql\Capabilities` with `forVersion(ServerVersion)`
   returning the supported `SqlFeature` set.
3. `src/Sql/Rewriter/`: AST rewriters for that driver, for example
   `PhpDb\Mysql\Sql\Rewriter\FetchFirstToLimit`, `OffsetWithoutLimit`, boolean literal handling,
   type normalisation.
4. `src/Sql/ParameterTypeMap.php`: `PhpDb\<Driver>\Sql\ParameterTypeMap` maps parser parameter
   types to driver bind types.
5. `src/Container/SqlPlatformFactory.php`: `PhpDb\Mysql\Container\SqlPlatformFactory`,
   `PhpDb\Pgsql\Container\SqlPlatformFactory`, or `PhpDb\Sqlite\Container\SqlPlatformFactory`;
   builds a platform for one adapter's driver instance and its detected or configured
   `ServerVersion`.
6. A `PhpDb\Mysql\ConfigProvider`, `PhpDb\Pgsql\ConfigProvider`, or `PhpDb\Sqlite\ConfigProvider`
   entry registering the driver's platform factory so the adapter abstract factory can build the
   platform for each adapter's driver. Driver packages do not register a global
   `PhpDb\Sql\Platform\PlatformInterface::class` alias; named adapters may use different drivers
   or server versions in the same container (section 7).

Driver packages do not define value-quoting methods for the parser path and do not touch raw SQL
nodes.

## 7. Named adapters

Named adapter support is provided by the adapter abstract factory in phpdb core, not by the
parser. It is retained in 2.0 as the only named entry point in the architecture and is the
mechanism for splitting read and write adapters.

- `PhpDb\ConfigProvider` registers `PhpDb\Container\AbstractAdapterInterfaceFactory` under
  `abstract_factories`. `PhpDb\ConfigProvider::NAMED_ADAPTER_KEY` (`adapters`) holds the entries
  under the `AdapterInterface::class` config key.
- Each named adapter entry has its own `driver` and connection configuration. The abstract factory
  builds a driver, a platform, a result set prototype, and a profiler per requested name and
  returns an `AdapterInterface` for that name.
- Configuration shape:

```php
use PhpDb\Adapter\AdapterInterface;
use PhpDb\ConfigProvider;
use PhpDb\Mysql\Driver;

return [
    AdapterInterface::class => [
        ConfigProvider::NAMED_ADAPTER_KEY => [
            'ReadAdapter'  => [
                'driver'     => Driver::class,
                'connection' => [/* read replica connection */],
            ],
            'WriteAdapter' => [
                'driver'     => Driver::class,
                'connection' => [/* primary connection */],
            ],
        ],
    ],
];
```

- Each named adapter owns its platform instance. The abstract factory resolves the platform for
  the adapter it is building through the driver package's factory (`PhpDb\Mysql\Container\SqlPlatformFactory`,
  `PhpDb\Pgsql\Container\SqlPlatformFactory`, or `PhpDb\Sqlite\Container\SqlPlatformFactory`),
  using that adapter's driver and `ServerVersion`. Two named adapters can therefore use different
  drivers or server versions and each gets the matching platform and capability set.
- There is no platform `getName()` and no platform-name lookup. The named adapter's service name is
  the identity. A consumer that splits read and write paths, such as webware message bus handlers,
  resolves the named adapter service it needs (`ReadAdapter` or `WriteAdapter`) at composition
  time. php-db does not inspect statements or platforms to route queries; the named adapter entry
  is the boundary.

## 8. Parser scope for version 1

Input is standard SQL:2023 only. Dialect SQL is output only.

Version 1 grammar:

- expressions: literals, parameters (`?` and named), identifiers, operators, `CASE`, `CAST`,
  `COALESCE`, `NULLIF`, functions, `IS [NOT] NULL`, `[NOT] IN`, `[NOT] BETWEEN`, `[NOT] LIKE`,
  `EXISTS`, scalar and quantified subqueries, row constructors
- `SELECT`: `WITH [RECURSIVE]` CTEs, `DISTINCT`, select list and aliases, `FROM`, joins including
  `LEFT`/`RIGHT`/`FULL OUTER`, `WHERE`, `GROUP BY`, `HAVING`, window functions with `OVER` and
  frames, `ORDER BY` with `NULLS FIRST`/`NULLS LAST`, `FETCH FIRST ... ROWS ONLY` and `OFFSET`,
  `UNION`/`INTERSECT`/`EXCEPT` with `ALL`/`DISTINCT`
- DML: `INSERT` (values and `INSERT ... SELECT`), `UPDATE`, `DELETE`
- DDL: `CREATE TABLE`, `ALTER TABLE`, `DROP TABLE`, column types, and constraints

Deferred beyond version 1: `MERGE`, SQL/JSON functions and SQL:2023 JSON extensions,
`MATCH_RECOGNIZE`, and SQL/PGQ property graph queries. They parse to a named
`UnsupportedFeatureException`, not a generic syntax error.

## 9. Retained components: TableGateway, RowGateway, ResultSet, Feature

Only the SQL layer is greenfield. TableGateway, RowGateway, ResultSet, and the Feature system are
retained in phpdb core with their historical namespaces and are adapted to the new SQL and adapter
contracts.

Retained classes:

- `PhpDb\TableGateway\*`: `TableGateway`, `AbstractTableGateway`, `TableGatewayInterface`,
  `Exception\*`, and `Feature\*` (`FeatureInterface`, `FeatureSet`, `AbstractFeature`,
  `EventFeature`, `EventFeatureEventsInterface`, `EventFeature\TableGatewayEvent`,
  `GlobalAdapterFeature`, `MetadataFeature`, `PrimaryReplicaFeature`, `MasterSlaveFeature`,
  `RowGatewayFeature`, `SequenceFeature`).
- `PhpDb\RowGateway\*`: `RowGateway`, `AbstractRowGateway`, `RowGatewayInterface`, `Exception\*`,
  and `Feature\*` (`FeatureInterface`, `FeatureSet`).
- `PhpDb\ResultSet\*`: `ResultSetInterface`, `AbstractResultSet`, `ResultSet`, `ArrayResultSet`,
  `HydratingResultSet`, `ObjectResultSet`, `RowPrototypeResultSet`, `RowPrototypeInterface`,
  `ResultSetReturnType`, the narrow result set interfaces, and `Exception\*`.
- `PhpDb\Feature\FeatureInterface`: the base feature contract.

Adaptation rules:

- Gateways construct migrated `PhpDb\Sql\*` AST nodes and compile them through the adapter's
  `PhpDb\Sql\Platform\PlatformInterface` to a `CompiledStatement`, then prepare and execute
  through the driver. TableGateway and RowGateway no longer depend on a `PhpDb\Sql\Sql` object or
  on `getSqlString()`.
- No gateway or feature reads `PlatformInterface::getName()`; that method is removed. In
  particular, `SequenceFeature` currently branches on `$platform->getName()` and builds raw SQL
  strings. In 2.0 it uses `SqlFeature` capabilities and AST-built statements instead.
- Any SQL built inside a feature goes through the AST and platform compilation, not raw string
  concatenation.
- Read/write split features (`PrimaryReplicaFeature`, `MasterSlaveFeature`) are retained for
  compatibility, but the preferred 2.0 composition for read/write splitting is named adapters
  (section 7). Feature wiring must work with the named adapter services.
- `RowGatewayFeature` continues to populate a `RowPrototypeResultSet` with a `RowGateway`
  prototype; `RowGatewayInterface` continues to extend `RowPrototypeInterface`.

### ResultSet as generators

The 0.6.x `AbstractResultSet` hand-rolls `Iterator` with `$position`, `$sourcePosition`,
`$readsDirectly`, `$storesRows`, `$storesMappedRows`, `$bufferedRows`, and manual `rewind()`,
`valid()`, `next()`, `key()`, and `current()` methods. The 2.0 ResultSet replaces the manual
iterator with `IteratorAggregate` and generators while retaining `RowBufferState` and the buffering
lifecycle it describes:

- `ResultSetInterface` extends `IteratorAggregate` and `Countable`. `getIterator(): Traversable`
  returns a generator; `foreach`, `iterator_to_array()`, and `toArray()` consume it.
- `RowBufferState` (`Pending`, `Storing`, `Passthrough`, `Disabled`) is retained. Buffering is a
  lifecycle, not an iterator mechanic: `Pending` allows `buffer()` before iteration, `Storing`
  buffers rows as they are read for later passes, `Passthrough` applies when the source is already
  its own buffer (an array or a buffered `ResultInterface`), and `Disabled` is settled when
  iteration begins unbuffered. `buffer()`, `isBuffered()`, `initialize()`, and their transitions
  and exceptions keep the historical behavior.
- `AbstractResultSet` selects a generator per state. The data source is resolved to an `Iterator`
  (arrays become `ArrayIterator`), each raw row passes through `mapRow()`, and rows are yielded.
  The `Storing` generator holds rows in `$bufferedRows` as they are read and yields them again on
  every later iteration. The `Passthrough` generator iterates the source directly. The `Disabled`
  and `Pending` paths yield one pass and cannot start buffering once iteration has begun.
- Row identity semantics are preserved: `ResultSet` maps fresh rows on each buffered pass;
  `HydratingResultSet` hands out the same hydrated objects on later buffered passes;
  `RowPrototypeResultSet` clones the prototype per raw row; `ArrayResultSet` yields arrays;
  `ObjectResultSet` passes object rows through untouched. The `HOLDS_MAPPED_ROWS` distinction is
  retained and determines whether the `Storing` generator buffers raw or mapped rows.
- `getFieldCount()` peeks the first row once through the generator and caches the count.
  `count()` returns the buffered count or the `Countable` data source count. `initialize()` and
  clone semantics are preserved so TableGateway can keep cloning its result set prototype and
  calling `initialize($result)`.
- The manual iterator state is removed: `$position`, `$sourcePosition`, the derived booleans
  `$readsDirectly`, `$storesRows`, and `$storesMappedRows`, and the manual `rewind()`, `valid()`,
  `next()`, `key()`, and `current()` methods. Direct calls to those methods on a result set are not
  part of the 2.0 API; this is a 2.0 major-version change and affected callers in phpdb and
  webware are audited during migration.

## 10. Migration from 0.6.x to 2.0

There is no compatibility bridge. The 2.0 line moves the `PhpDb\Sql\*` classes out of phpdb core
and replaces their implementations with the AST and builder model in this document. A 2.0
application upgrades its calls; there is no shim that accepts 0.6.x objects. The proven R&D code
migrates into `php-db/phpdb` branch `2.0.x` with git history preserved.

| 0.6.x class or call | 2.0 home and behavior |
|---|---|
| `PhpDb\Sql\Select`, `Insert`, `Update`, `Delete`, `Combine` | `PhpDb\Sql\*` immutable AST nodes with fluent construction |
| `PhpDb\Sql\Predicate\*` | `PhpDb\Sql\Predicate\*`; every value operand is `Argument\Value` |
| `PhpDb\Sql\Expression`, `Literal` | raw SQL nodes, parser-validated or built through `TrustedSql`; no `quoteValue` substitution |
| `PhpDb\Sql\Argument\*` | typed argument nodes; values are parameters, identifiers are objects |
| `PhpDb\Sql\Ddl\*` | `PhpDb\Sql\Ddl\*` AST nodes rendered by platforms |
| `PhpDb\Sql\Platform\*` | `PhpDb\Sql\Platform\*` strategy and true decorators; driver platforms live in driver packages; `PlatformInterface::getName()` is removed |
| `PhpDb\Sql\Sql::prepareStatementForSqlObject()` | `PlatformInterface::compile()` returns `CompiledStatement`; the driver `prepare()` consumes it |
| `PhpDb\Container\AbstractAdapterInterfaceFactory` | retained for named adapters; each named adapter resolves its own driver and platform through `PhpDb\<Driver>\Container\SqlPlatformFactory` |
| `PhpDb\ResultSet\*` | retained; `ResultSetInterface` becomes `IteratorAggregate` with generators; `RowBufferState` and buffering semantics retained; manual iterator internals removed |
| `PhpDb\TableGateway\*`, `PhpDb\RowGateway\*`, `PhpDb\Feature\FeatureInterface` | retained; gateways compile `PhpDb\Sql\*` AST to `CompiledStatement`; features drop platform-name branching and raw SQL |

`phpdb-sql92` is not migrated and is not part of the 2.x/3.x line.

## 11. Verification and enforcement

- `test/security/InjectionPayloadCorpusTest.php` runs a payload corpus (quotes, backslashes, null
  bytes, comment markers, stacked-statement fragments) through every builder value position and
  every platform: emitted SQL must be byte-identical regardless of payload, and the payload must
  appear only in `CompiledStatement::getParameterContainer()`.
- Identifier tests feed adversarial names and assert quote doubling by each platform.
- Placeholder-count assertions run for every compiled statement.
- Parser and lexer tests assert source spans on errors, round-trip parsed statements, and fuzz
  malformed input for crashes and hangs.
- Named adapter tests configure `ReadAdapter` and `WriteAdapter` through the abstract factory and
  assert separate adapters, separate platform instances, and capabilities matching each adapter's
  driver and `ServerVersion`.
- ResultSet generator tests cover unbuffered single-pass iteration, buffered repeated passes, row
  identity rules, field count, count, empty sources, and the exceptions for misused buffering.
- Retained gateway tests cover TableGateway select/insert/update/delete, RowGateway save/delete,
  FeatureSet hooks, RowGatewayFeature with `RowPrototypeResultSet`, EventFeature, MetadataFeature,
  PrimaryReplicaFeature, and SequenceFeature without any platform-name lookup.
- API tests assert `PlatformInterface` and platform classes expose no `getName()` method and no
  platform-name lookup exists.
- Mago guard rules forbid `Expression`/`Literal`/`TrustedSql` construction outside the parser and
  explicit factory, and forbid interpolating values into SQL-bearing constructors.
