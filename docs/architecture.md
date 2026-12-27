# phpdb-parser Architecture

Status: Draft for discussion, R&D for phpdb 2.0
Date: 2026-12-26
Applies to: php-db 2.x and 3.x

## 1. Purpose and boundaries

This repository is R&D for phpdb 2.0: a viability prototype where the design can change direction
freely. Once the design is proven viable and `php-db/phpdb` 1.0 has been cut, the code migrates
into `php-db/phpdb` on branch `2.0.x` with git history preserved and is adapted there. Migration is
deferred until after the 1.0 cut so 1.0 maintenance is not mixed with the 2.0 SQL rewrite; a
`2.0.x` branch may exist beforehand as an inactive placeholder. `phpdb-parser` is not a published package. The 2.0
delivery is the single `php-db/phpdb` package with the `PhpDb\` root mapped to `src/` (containing
`Sql`, `Adapter`, `ResultSet`, `TableGateway`, `RowGateway`, `Metadata`, `Profiler`, `Container`,
and `Feature`), and driver packages depend on `php-db/phpdb`.

`phpdb-parser` is the SQL layer for the php-db 2.x/3.x line. The 0.6.x builder, the old decorator
platform, and `phpdb-sql92` are not carried forward. The former `PhpDb\Sql\*` classes (statements,
expressions, predicates, arguments, DDL nodes) move out of phpdb core and are redesigned here as
the AST and builder model.

The package owns:

- the lexer, parser, and AST for the supported standard SQL surface up to SQL:2023
- the `PhpDb\Sql\*` AST nodes and fluent construction API migrated from phpdb
- `PlatformInterface`, the compilation strategy implemented by each driver package
- `AbstractPlatform`, the standard SQL renderer shared by all platforms: the SQL:2023 Common
  Profile is the mandatory baseline, and constructs outside it are optional tagged features
- `CompiledStatement`, the SQL text and parameter container produced by compilation
- the capability model keyed by SQL feature ids

SQL:2023 is the source of the accepted standard syntax and feature vocabulary. The mandatory
conformance floor is the [SQL:2023 Common Profile](sql-2023-baseline.md): the client-language and
optional features common to the supported MySQL, MariaDB, PostgreSQL, and SQLite LTS releases.
SQL-92 is not the baseline. Constructs outside the Common Profile are optional `SqlFeature` nodes
that a platform either supports, rewrites, or rejects through `GuardPlatform`.
`SqlFeature::isBaseline()` identifies `CORE` and the 22 optional-profile cases as mandatory; every
other case is capability-gated. This also explains why the old
`PhpDb\Adapter\Platform\Sql92` class is removed: the class was the legacy adapter platform
implementation, not the standard baseline itself.

The package does not own adapters, drivers, connections, result sets, table gateways, or row
gateways. Those are retained in phpdb core with their historical names, consume `CompiledStatement`,
and are planned in section 9. ResultSet is refactored to generators with no userland buffering;
buffering belongs to `PhpDb\Adapter\Driver\ResultInterface` and each driver's native extension.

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
| Identifiers | `PhpDb\Sql\Argument\Identifier`, `PhpDb\Sql\TableIdentifier` | migrated from phpdb, now objects quoted by the platform; `TableIdentifier` is the schema-aware identifier produced by `PhpDb\SchemaFactory` (section 12.10) |
| Bound parameters | `PhpDb\Sql\Argument\Value` | the only path for runtime values |
| Typed non-parameter literals | `PhpDb\Sql\Argument\Literal` | closed builder factories for `int`, `bool`, `null`, and validated numeric text; produces typed literal nodes |
| Raw SQL | `PhpDb\Sql\Expression`, `PhpDb\Sql\Literal` | trusted factories only |
| Placeholders | `PhpDb\Sql\Argument\Placeholder` | parsed `?` or `:name` marker with no value yet |
| SQL types | `PhpDb\Sql\TypeInterface`, `PhpDb\Sql\ValueInterface`, `PhpDb\Sql\Type\*`, `PhpDb\Sql\Value\*` | SQL-92 base type vocabulary in core; driver packages add later-edition and vendor types (section 12.11) |
| Literal nodes | `PhpDb\Sql\Literal\TypedLiteral` | single parser-created typed literal node wrapping a `ValueInterface` representation that is also its `TypeInterface` descriptor and decoded payload; no runtime string factory |
| Query builder facade | `PhpDb\Sql\QueryBuilder` | replaces the historical facade; a `Sql` class in the `PhpDb\Sql` namespace is forbidden by the no-repeated-namespace-segment rule |
| Sort direction enum | `\SortDirection` (global) | built-in PHP 8.6 enum from RFC `enum SortDirection`; php-db supplies a verbatim polyfill for PHP 8.4.1 to 8.5, deprecated once the minimum PHP version reaches 8.6 |
| DDL | `PhpDb\Sql\Ddl\CreateTable`, `AlterTable`, `DropTable`, `Column\Column`, `Constraint\*` | migrated from phpdb; columns compose a `TypeInterface`, not one column class per SQL type |
| Platform strategy | `PhpDb\Sql\Platform\PlatformInterface` | new contract replacing the decorator platform |
| Base platform | `PhpDb\Sql\Platform\AbstractPlatform` | structural SQL renderer; no concrete `Type\*` knowledge; SQL:2023 Common Profile baseline, non-profile constructs tagged optional |
| Standard platform | `PhpDb\Sql\Platform\Platform` | SQL-92 reference type and typed-literal renderings; extensible by driver platforms |
| Driver platform | `PhpDb\Mysql\Sql\Platform`, `PhpDb\Pgsql\Sql\Platform`, `PhpDb\Sqlite\Sql\Platform` | each driver package owns type names, typed literal syntax, and its own `Type\*` and `Value\*` classes |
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
- **SEC-003:** Runtime value rendering is limited to the closed builder factories in
  `PhpDb\Sql\Argument\Literal`: `int`, `bool`, `null`, and validated numeric values. There is no
  runtime string literal factory. Strings supplied at runtime are always `Argument\Value`
  parameters. String and other typed literals authored in trusted SQL text are parser-created
  `PhpDb\Sql\Literal\TypedLiteral` nodes wrapping a `ValueInterface` representation that is both
  their `TypeInterface` descriptor and decoded payload; the platform renders string literals by
  doubling the single quote. Builder code cannot construct a string literal node.
  `Argument\Literal` produces the same typed literal representation, not a separate literal type
  vocabulary.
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
  a prepared statement. Text handed to `StatementParser::parse()` or `ExpressionParser` is trusted
  to define structure only; passing untrusted text there is equivalent to granting SQL authorship
  and is documented as a separate trust boundary. `AdapterInterface::query(string)`,
  `executeQuery(string)`, `prepareQuery(string)`, `createStatement(?string)`,
  `ConnectionInterface::execute(string)`, `getHelpers()` and all `quoteValue` /
  `quoteTrustedValue` methods are removed from the 2.0 API.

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

`ParameterContainer` is the single parameter container type in 2.0. It is a readonly positional
collection of `Argument\Value` nodes in final placeholder order. The historical
`PhpDb\Adapter\ParameterContainer` is removed. Driver code reads each value and its optional
`TypeInterface` descriptor instance and binds them directly; there is no parameter type map.

### Execution bridge

`PhpDb\Sql\QueryBuilder` replaces the historical statement facade. It is the only facade class:
a class named `Sql` inside the `PhpDb\Sql` namespace is forbidden because it repeats the `Sql`
namespace segment. It is
constructed with an `AdapterInterface` and an optional schema-aware table identifier or string
table, and exposes immutable `select()`, `insert()`, `update()`, `delete()` methods returning AST
nodes, `compile(SqlInterface $sqlObject): CompiledStatement`, `getAdapter()`, `getTable()`,
`setTable()`, and `hasTable()`. A string table is one identifier and is never split on dots.
Schema-qualified names use a schema-aware table identifier built from explicit parts;
`SchemaFactory` produces `TableIdentifier`, which implements `TableIdentifierInterface`
(section 12.10). TableGateway and RowGateway accept a `QueryBuilder` or an `AdapterInterface`.

The adapter and driver contracts accept compiled statements only:

```php
interface AdapterInterface
{
    public function prepareStatement(CompiledStatement $compiled): Driver\StatementInterface;

    public function executeStatement(CompiledStatement $compiled): Driver\ResultInterface;

    public function createStatement(?CompiledStatement $compiled = null): Driver\StatementInterface;

    public function getPlatform(): PlatformInterface;

    // existing driver, result prototype, profiler, and transaction accessors remain
}

interface Driver\StatementInterface
{
    public function setParameterContainer(Sql\ParameterContainer $parameters): self;

    public function prepare(): self;

    public function execute(): ?Driver\ResultInterface;
}
```

`AdapterInterface::prepareStatement()` and `executeStatement()` build the driver statement, bind
every `Argument\Value` from the value and its `TypeInterface` descriptor, prepare the SQL, and
return the statement or result. `DriverInterface::createStatement(?CompiledStatement)` stores the compiled
SQL and parameter container. `StatementInterface::prepare()` has no SQL string argument and
`execute()` has no parameters argument once prepared. No application path accepts raw SQL text.

Legacy platform and container types are removed: `PhpDb\Adapter\Platform\PlatformInterface`,
`PhpDb\Adapter\Platform\AbstractPlatform`, `PhpDb\Adapter\Platform\Sql92`, driver
`AdapterPlatform` classes, `PhpDb\Adapter\ParameterContainer`, `Adapter::getHelpers()`,
`Adapter::query()`, `Adapter::executeQuery(string)`, `Adapter::prepareQuery(string)`,
`ConnectionInterface::execute(string)`, and every `quoteValue` / `quoteTrustedValue` /
`getName` platform method. Identifier quoting for metadata and driver internals uses
`PhpDb\Sql\Platform\AbstractPlatform::quoteIdentifier(Argument\Identifier): string` and
`quoteIdentifierChain(Argument\QualifiedIdentifier): string`, which accept identifier objects and
never raw strings. The retained integration classes are `AdapterAwareInterface`,
`AdapterAwareTrait`, `SchemaAwareInterface`, `AdapterInterfaceDelegator`,
`TableIdentifierFactory`, `AdapterInterfaceFactory`, and `AbstractAdapterInterfaceFactory`.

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

`AbstractPlatform` renders AST structure only: node dispatch, SELECT clauses, predicate and list
composition, aliases, placeholder formatting, and parameter collection. It imports no concrete
`Type\*` class and renders no type name or typed literal. The SQL:2023 Common Profile is its
mandatory output baseline; constructs outside the profile are rendered in standard form when
present and carry an optional `SqlFeature` tag. It has one protected `process*` method per node
type, writes
placeholders through a `CompileContext`, and has no value-quoting method.

The concrete `PhpDb\Sql\Platform\Platform` provides the SQL-92 reference type and typed-literal
renderings and is extensible. A driver platform subclasses it and overrides token-level and
type-level differences: identifier quoting, placeholder token, operator spelling, function names,
type names, typed literal syntax, and rendering for its own `PhpDb\<Driver>\Sql\Type\*` classes.
Unchanged SQL-92 base types can be delegated to the parent.

```php
namespace PhpDb\Mysql\Sql;

use PhpDb\Sql\CompiledStatementInterface;
use PhpDb\Sql\Platform\CapabilitiesInterface;
use PhpDb\Sql\Platform\GuardPlatform;
use PhpDb\Sql\Platform\Platform as StandardPlatform;
use PhpDb\Sql\Platform\RewritePlatform;
use PhpDb\Sql\Platform\ServerVersion;
use PhpDb\Sql\SqlInterface;

final class Platform extends StandardPlatform
{
    public function __construct(
        private readonly ServerVersion $version,
        CapabilitiesInterface $capabilities,
    ) {
        parent::__construct($capabilities);
    }

    public function compile(SqlInterface $sqlObject): CompiledStatementInterface
    {
        return (new GuardPlatform(
            new RewritePlatform(
                $this,
                [new FetchFirstToLimit(), new OffsetWithoutLimit()],
            ),
            $this->getCapabilities(),
        ))->compile($sqlObject);
    }
}
```

`Capabilities` answers `supports(SqlFeature $feature): bool` and `maxParameters(): int`. The
SQL:2023 Common Profile is the baseline: `SqlFeature::CORE` is the aggregate marker for the 98
common Core client-language features, `SqlFeature::isBaseline()` also marks the 22 optional-profile
features, and `Capabilities::supports()` always accepts every baseline feature. `GuardPlatform`
never rejects a baseline feature. Constructs outside the Profile are optional `SqlFeature` cases
(for example `F292` for `UNIQUE NULLS NOT DISTINCT`, `T054` for `GREATEST` and `LEAST`, `T626` for
`ANY_VALUE`, `T662` for underscore numeric literals, plus cases for `FILTER`, grouping sets,
`MERGE`, and other non-profile constructs). Every non-profile AST node carries its `SqlFeature`
and is checked against the platform capability set, then supported, rewritten, or rejected.

Driver capability classes offer `forVersion(ServerVersion): Capabilities` and
`forConnection(DriverInterface $driver, ServerVersion $version): Capabilities`. The connection
form is authoritative: it inspects runtime profile facts (MySQL `sql_mode`, MariaDB versus MySQL
flavor from the version string, SQLite compile options and `SQLITE_MAX_VARIABLE_NUMBER`, PgSQL
extensions) and returns the capability set. The MySQL driver owns MariaDB as a capability flavor
selected from the detected version string. Platform output is deterministic and does not depend on
`sql_mode`: MySQL emits backticks, `CONCAT(...)`, and standard single-quote doubling rather than
depending on `ANSI_QUOTES`, `PIPES_AS_CONCAT`, or `NO_BACKSLASH_ESCAPES`. Capability checks cover
features that cannot be normalized; limits such as maximum placeholders come from
`maxParameters()`.

## 6. Driver package contract

Each driver package owns its own root namespace: `phpdb-mysql` maps to `PhpDb\Mysql\*`,
`phpdb-pgsql` maps to `PhpDb\Pgsql\*`, and `phpdb-sqlite` maps to `PhpDb\Sqlite\*`. Shared
contracts live only in `PhpDb\Sql\*`; a driver package never declares a class under another
driver's namespace.

Each driver package (`phpdb-mysql`, `phpdb-pgsql`, `phpdb-sqlite`) supplies, in its own namespace:

1. `src/Sql/Platform.php`: `PhpDb\Mysql\Sql\Platform`, `PhpDb\Pgsql\Sql\Platform`, or
   `PhpDb\Sqlite\Sql\Platform`; extends `PhpDb\Sql\Platform\Platform`, implements the driver
   token and type overrides, renders its `PhpDb\<Driver>\Sql\Type\*` classes, and composes the
   decorator chain.
2. `src/Sql/Capabilities.php`: `PhpDb\<Driver>\Sql\Capabilities` with `forVersion(ServerVersion)`
   and `forConnection(DriverInterface $driver, ServerVersion $version): PhpDb\Sql\Platform\Capabilities`.
3. `src/Sql/Rewriter/`: AST rewriters for that driver, for example
   `PhpDb\Mysql\Sql\Rewriter\FetchFirstToLimit` and `OffsetWithoutLimit`.
4. `src/Sql/Type/*.php` and `src/Sql/Value/*.php`: additional standard-edition and vendor types
   (for example MySQL `Json` and `DateTime`, PostgreSQL `Jsonb` and `Uuid`, SQLite affinity
   types) implementing `PhpDb\Sql\TypeInterface`. A matching value class extends the driver type
   and implements `PhpDb\Sql\ValueInterface`, inheriting `TypeInterface` from the type.
   Core knows only SQL-92 base type descriptors. The driver binding path consumes each
   `Argument\Value` and its optional `TypeInterface` instance directly; there is no parameter type
   map.
5. `src/Container/SqlPlatformFactory.php`: `PhpDb\Mysql\Container\SqlPlatformFactory`,
   `PhpDb\Pgsql\Container\SqlPlatformFactory`, or `PhpDb\Sqlite\Container\SqlPlatformFactory`;
   builds `PhpDb\<Driver>\Sql\Platform` for one adapter's driver instance, resolved `ServerVersion`,
   and `forConnection()` capabilities. Server version resolution order is: explicit adapter config
   `'server_version'`, then driver detection from the connection (`SELECT VERSION()` for MySQL and
   MariaDB, `server_version` / `server_version_num` for PgSQL, `sqlite_version()` for SQLite),
   cached on the connection. An explicit `'capabilities'` override may replace the detected set.
6. A `PhpDb\Mysql\ConfigProvider`, `PhpDb\Pgsql\ConfigProvider`, or `PhpDb\Sqlite\ConfigProvider`
   entry contributing to the core platform-factory registry. Each driver package registers its
   factories in `ConfigProvider` under `AdapterInterface::class` and the
   `'platform_factories'` key, mapping driver class to `SqlPlatformFactory` class, for example
   `PhpDb\Mysql\Driver::class => PhpDb\Mysql\Container\SqlPlatformFactory::class` and the PDO
   driver classes of that package (`Pdo\Mysql::class` and equivalents).
   `PhpDb\Adapter\Platform\PlatformResolver` reads that merged map and resolves a platform for a
   built driver. Driver packages do not register a global
   `PhpDb\Sql\Platform\PlatformInterface::class` alias; named adapters may use different drivers
   or server versions in the same container (section 7).

Driver packages do not define value-quoting methods for the parser path and do not touch raw SQL
nodes.

### PHP 8.4 PDO driver subclasses

The PHP minimum is 8.4.1, so the PDO driver packages target the platform-specific `Pdo\*`
subclasses that extend `PDO`: `Pdo\Mysql`, `Pdo\Pgsql`, `Pdo\Sqlite`, and the other `Pdo\*`
classes shipped for installed extensions.

- `PhpDb\Mysql\Pdo\Connection`, `PhpDb\Pgsql\Pdo\Connection`, and
  `PhpDb\Sqlite\Pdo\Connection` hold and expose the typed subclass (`Pdo\Mysql`, `Pdo\Pgsql`,
  `Pdo\Sqlite`) as their connection resource rather than generic `PDO`.
- Driver factories construct the matching `Pdo\*` subclass directly or through `PDO::connect()`,
  which returns the driver-specific subclass. Plain `new PDO()` returns generic `PDO` and must
  not be the construction path when the typed subclass is required.
- `platform_factories` includes both `PhpDb\<Driver>\Driver` and `Pdo\<Driver>` mappings so
  platform resolution works when either driver wrapper or PDO connection class is supplied.
- A `Pdo\*` class exists only when its PDO extension is loaded. Driver factories require the
  matching `ext-pdo_*` extension and do not reference an unavailable subclass on another PDO
  path.
- Driver-specific methods stay in the driver package or typed connection resource, never in
  `PhpDb\Sql\*` or the shared platform contract:
  - `Pdo\Mysql`: `getWarningCount()`.
  - `Pdo\Pgsql`: `copyFromArray()`, `copyFromFile()`, `copyToArray()`, `copyToFile()`,
    `escapeIdentifier()`, `getNotify()`, `getPid()`, `lobCreate()`, `lobOpen()`, `lobUnlink()`,
    and `setNoticeCallback()`.
  - `Pdo\Sqlite`: `createAggregate()`, `createCollation()`, `createFunction()`,
    `loadExtension()`, `openBlob()`, and `setAuthorizer()`.
- PgSQL `lobCreate()` and `lobOpen()` and SQLite `openBlob()` are the PDO path for LOB streaming;
  MySQL `getWarningCount()` and PgSQL notification methods are available to driver metadata and
  capability code.
- `Pdo\Pgsql` ships its own SQL query parser covering single-quoted literals, C-style escape
  strings, dollar-quoted strings, comments, and `??` escaping for the `?` operator. The PDO
  PgSQL platform must verify placeholder output against that parser, including whether `$1`
  or `?` is used on the PDO path, before driver tests pass.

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

- Each named adapter owns its platform instance. The abstract factory calls the core
  `PhpDb\Adapter\Platform\PlatformResolver` for the adapter it is building. The resolver looks up
  the factory registered for that driver class in the platform-factory registry and invokes
  `PhpDb\<Driver>\Container\SqlPlatformFactory` with that adapter's driver, `ServerVersion`, and
  capabilities. Two named adapters can therefore use different drivers or server versions and
  each gets the matching platform and capability set. The default `AdapterInterfaceFactory` uses
  the same resolver.
- There is no platform `getName()` and no platform-name lookup. The named adapter's service name is
  the identity. A consumer that splits read and write paths, such as webware message bus handlers,
  resolves the named adapter service it needs (`ReadAdapter` or `WriteAdapter`) at composition
  time. php-db does not inspect statements or platforms to route queries; the named adapter entry
  is the boundary.

## 8. Parser scope for version 1

Input is standard SQL syntax through SQL:2023 only; platform dialect SQL is output only and never
parsed back. The conformance baseline is the [SQL:2023 Common Profile](sql-2023-baseline.md)
(`SqlFeature::CORE` and `SqlFeature::isBaseline()`): every platform must render every Profile
feature natively or through a deterministic rewrite. Constructs outside the Profile are accepted by the
parser and AST as optional, capability-tagged features; a platform supports, rewrites, or rejects
them according to its `Capabilities`. SQL:2023 is the syntax and feature vocabulary; the Common
Profile is the required floor.

### Version 1 grammar

- literals: numeric, string, national and Unicode string, hex and binary, `DATE`, `TIME`,
  `TIMESTAMP`, `INTERVAL` with qualifiers, boolean, `NULL`, `UNKNOWN`
- placeholders: `?` positional and `:name` named (section "Placeholders and literals")
- expressions: identifiers (including quoted, Unicode delimited, qualified, and aliases), unary
  and binary operators, `CASE`, `CAST` with the standard cast type grammar (character, national,
  Unicode, binary, numeric with precision and scale, boolean, date, time and timestamp with
  precision and time zone, interval with qualifiers), `COALESCE`, `NULLIF`, `GREATEST`, `LEAST`,
  standard functions including `EXTRACT`, `POSITION`, `SUBSTRING ... FROM ... FOR`, `OVERLAY`,
  extended `TRIM`, `GROUPING()`, `IS [NOT] NULL`, `IS [NOT] TRUE/FALSE/UNKNOWN`,
  `IS [NOT] DISTINCT FROM`, `[NOT] IN`, `[NOT] BETWEEN`, `[NOT] LIKE ... ESCAPE`,
  `EXISTS`, scalar and quantified `ANY`/`SOME`/`ALL` subqueries, row constructors, `COLLATE`,
  `AT TIME ZONE`, aggregate `DISTINCT` and `FILTER (WHERE ...)`
- `SELECT`: `WITH [RECURSIVE]` CTEs including `SEARCH`/`CYCLE`, `DISTINCT`, select list and
  aliases, `FROM` with derived tables and `LATERAL`, joins including `LEFT`/`RIGHT`/`FULL OUTER`,
  `WHERE`, `GROUP BY` with `GROUPING SETS`/`CUBE`/`ROLLUP`, `HAVING`, window functions with `OVER`,
  named `WINDOW` clauses and `ROWS`/`RANGE`/`GROUPS` frames, `ORDER BY` with
  `NULLS FIRST`/`NULLS LAST`, `OFFSET ... ROW|ROWS`, `FETCH FIRST|NEXT ... ROWS ONLY|WITH TIES`,
  `UNION`/`INTERSECT`/`EXCEPT` with `ALL`/`DISTINCT`, `VALUES` as a derived table
- DML: `INSERT ... VALUES` including multi-row values, `DEFAULT` values, `INSERT ... SELECT`,
  `INSERT ... DEFAULT VALUES`, `UPDATE` including row-value assignments, `DELETE`, and `WITH` on
  `INSERT`, `UPDATE`, and `DELETE`
- DDL: `CREATE TABLE`, `ALTER TABLE`, `DROP TABLE`, column types, and constraints

Deferred beyond version 1: `MERGE`, SQL/JSON functions and SQL:2023 JSON extensions,
`MATCH_RECOGNIZE`, SQL/PGQ property graph queries, `SIMILAR TO`, `TABLE`, `FETCH ... PERCENT`, and
`SQL/PSM`. They parse to a named `UnsupportedFeatureException` carrying the `SqlFeature`, not a
generic syntax error.

`limit()` and `offset()` on the builder lower to standard `FETCH FIRST` and `OFFSET` AST nodes.
There are no dialect-specific `LIMIT` or `LENGTH` AST nodes; MySQL and SQLite rewriters emit their
dialect clauses from the standard nodes.

### Placeholders and literals

- `PhpDb\Sql\Argument\Placeholder` is the parsed marker node. It carries either a positional
  ordinal from `?` or a name from `:name` and holds no value. `$1` is not accepted as input; it is
  only platform placeholder output for pgsql.
- `PhpDb\Sql\Argument\Value` is a bound runtime value. Builder value positions produce it. The
  compiler turns each placeholder occurrence into a parameter slot whose value is supplied by
  `CompileContext` or a bound placeholder map.
- A statement uses either only positional placeholders or only named placeholders. Mixing throws
  `ParseException`. Named placeholders are `[A-Za-z_][A-Za-z0-9_]*`; a missing or extra binding
  throws `InvalidArgumentException::forParameterBinding()`, and a repeated named placeholder emits
  one parameter slot per occurrence in emitted order so `?` platforms receive the value repeatedly.
- `CompiledStatement` contains the SQL text with platform placeholders and a readonly
  `ParameterContainer` of `Argument\Value` nodes in placeholder order. The emitter asserts that
  the placeholder count equals the parameter count and that the count does not exceed the
  platform `Capabilities::maxParameters()`.
- Typed literal nodes are a single `PhpDb\Sql\Literal\TypedLiteral` class, not one class per
  literal kind. The node wraps a typed value representation (`TypeInterface&ValueInterface`), so
  the value object supplies both the SQL type descriptor and its decoded payload. Parser
  construction is not public: `StatementParser` and `ExpressionParser` create literals from
  trusted SQL text through a parser-only factory. `Argument\Literal` exposes the closed builder
  factories for `int`, `bool`, `null`, and validated numeric values only, and produces the same
  typed literal representation. No builder or runtime factory creates a string literal.
- The platform renders string literals by doubling the single quote (`'O''Brien'`), which is
  portable across the target platforms including MySQL with `NO_BACKSLASH_ESCAPES`. Runtime
  strings are always `Argument\Value` parameters and never reach this path. Type-specific literal
  syntax is rendered by the concrete or driver platform, not by `AbstractPlatform`.

### Tokens, identifiers, and multi-statement input

- `StatementParser::parse(string $sql): SqlInterface` parses exactly one statement with optional
  surrounding whitespace and at most one trailing semicolon. Any token after that, or a second
  statement, throws `ParseException::forTrailingToken()`. Multi-statement scripts are not accepted
  by `parse()`.
- The lexer keeps word tokens and a keyword table marks each word reserved or non-reserved.
  Reserved words require quoting as identifiers; non-reserved words may be used as identifiers and
  aliases where the standard allows. `AS` is accepted where the standard allows it.
- Identifiers preserve their spelling and a quoted flag. Unquoted identifiers are not case-folded
  by the parser; the server's dialect rules apply. Quoted and Unicode delimited identifiers are
  represented as `Argument\Identifier` values and quoted by the platform. Qualified names are
  explicit `Argument\QualifiedIdentifier` parts: catalog, schema, and object at most, with no
  string splitting. Identifier length is not truncated by the parser; the platform does not
  enforce server limits.
- Comments (`--` and `/* ... */`), string quoting, and delimiters are handled by the lexer with
  source spans on every token.

### Builder structure strings

- Identifying positions (table, schema, column, alias, constraint name) accept
  `Argument\Identifier` or a schema-aware table identifier object (`TableIdentifier`, produced by
  `SchemaFactory`; section 12.10). A plain `string` is exactly one identifier name and is quoted
  as a whole; it is never split on dots, spaces, operators, or `AS`.
  `schema.table` is one identifier with a dot in its name; qualified names require a table
  identifier built from explicit parts. `*` alone maps to a `Wildcard` node. Column aliases use
  the array key or explicit alias objects, not a string containing `AS`.
- Expression positions (predicate values, join conditions, `GROUP BY`, `HAVING`, `ORDER BY`,
  computed columns) accept AST nodes only (`PredicateInterface`, `ExpressionInterface`, function
  and value nodes, identifier nodes). No builder method parses a string as SQL. Developer-authored
  SQL fragments for expressions go through `ExpressionParser::parseExpression(string $sql)` or
  `TrustedSql::expression(string $sql)` and produce AST; runtime strings in expression positions
  are rejected as invalid arguments unless wrapped as `Argument\Value`.
- `where(array $predicates)` and `TableGateway`/`RowGateway` input arrays use array keys as
  identifiers and array values as `Argument\Value` parameters. Keys may be `Argument\Identifier`
  objects or plain strings interpreted as one identifier, never as SQL.
- `join($table, $on)` takes a `PredicateInterface` or `ExpressionInterface` for `$on`; string
  conditions are rejected. `order()` takes expression nodes paired with the built-in
  `\SortDirection` enum (`Ascending` or `Descending`) or another expression node; string fragments
  like `'name DESC'` are rejected. `group()`/`having()` accept identifier or expression nodes.

### Sort direction enum

The sort direction type is the global `\SortDirection` enum defined by RFC `enum SortDirection`
(PHP 8.6, ext/standard, status Implemented). It is an unbacked enum with exactly the cases
`Ascending` and `Descending`. The AST, parser, and builder use `\SortDirection` directly. Emitters
map it with `match`: `Ascending` to `ASC` and `Descending` to `DESC`.

For PHP 8.4.1 through 8.5, phpdb supplies a verbatim polyfill at
`src/Polyfill/SortDirection.php`, loaded through the composer `files` autoload and guarded by
`if (! enum_exists('SortDirection')) { enum SortDirection { case Ascending; case Descending; } }`.
No namespaced duplicate of `SortDirection` is created. When the minimum supported PHP version
reaches 8.6, the polyfill is deprecated in the changelog and docblock and removed in the following
major release.

## 9. Retained components: TableGateway, RowGateway, ResultSet, Feature, Metadata, Profiler

Only the SQL layer is greenfield. TableGateway, RowGateway, ResultSet, Feature, Metadata, and the
Profiler are retained in phpdb core with their historical namespaces and are adapted to the new SQL
and adapter contracts.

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
  `ResultSetReturnType`, the narrow result set interfaces, `RowPrototypeConfig`, and `Exception\*`.
- `PhpDb\Feature\FeatureInterface`: the base feature contract.
- `PhpDb\Metadata\*`: `MetadataInterface`, `Source\AbstractSource`, `TableObject`,
  `ColumnObject`, `ConstraintObject`, `TriggerObject`, `ViewObject`, `AbstractTableObject`,
  `Exception\*`, and the driver `Metadata\Source` implementations.
- `PhpDb\Adapter\Profiler\Profiler`, `ProfilerInterface`, and `ProfilerAwareInterface`.

Adaptation rules:

- Gateways construct migrated `PhpDb\Sql\*` AST nodes and compile them through the adapter's
  `PhpDb\Sql\Platform\PlatformInterface` to a `CompiledStatement`, then prepare and execute
  through the driver. TableGateway and RowGateway depend on `PhpDb\Sql\QueryBuilder` or an
  `AdapterInterface`, never on the historical `Sql` facade class or on `getSqlString()`.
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
- Metadata sources and objects are retained with their historical names. Metadata introspection
  builds AST statement nodes and compiles them through the adapter platform. Where a driver
  requires catalog syntax with no standard AST form (for example SQLite `PRAGMA`), the driver
  builds it inside the driver package with fixed `TrustedSql` fragments and `Argument\Identifier`
  for runtime names and `Argument\Value` for runtime values. No library or user string is
  interpolated. `MetadataFeature`, `RowGatewayFeature` primary key lookup, and
  `SchemaAwareInterface` continue to use this subsystem.
- The Profiler is retained. `ProfileShape` carries `sql`, `parameters`, `start`, `end`, and
  `elapse`; `parameters` is the `PhpDb\Sql\ParameterContainer` of the compiled statement. Profiling
  hooks sit on the `CompiledStatement` execution path in the adapter and driver. Existing consumers
  such as traccio `SqlProfilerPanel` read the same `ProfileShape` keys.

### ResultSet as generators

The 0.6.x `AbstractResultSet` hand-rolls `Iterator` and also buffers rows in userland. It carries
`RowBufferState`, `$position`, `$sourcePosition`, `$readsDirectly`, `$storesRows`,
`$storesMappedRows`, `$bufferedRows`, and manual `rewind()`, `valid()`, `next()`, `key()`, and
`current()` methods. The 2.0 ResultSet replaces the manual iterator with `IteratorAggregate` and
generators and removes userland buffering entirely:

- `ResultSetInterface` extends `IteratorAggregate` and `Countable`. `getIterator(): Traversable`
  returns a fresh generator; `foreach`, `iterator_to_array()`, and `toArray()` consume it.
- `ResultSet` has no buffering API and stores no rows. `buffer()`, `isBuffered()`,
  `RowBufferState`, `$bufferedRows`, `HOLDS_MAPPED_ROWS`, and the derived buffering booleans are
  removed. Replayability is a property of the data source, not of the result set.
- `AbstractResultSet::getIterator()` resolves the data source to an iterable and yields
  `mapRow($row)` for each raw row. An array source can be traversed again. A `ResultInterface`
  source can be traversed again only when the driver buffered it natively; otherwise the second
  traversal surfaces the driver's rewind failure or the generator's already-consumed error. The
  ResultSet does not catch it and does not fall back to userland storage.
- Buffering is owned by `PhpDb\Adapter\Driver\ResultInterface`. It keeps `buffer(): void` and
  `isBuffered(): bool` as the single buffering contract. `buffer()` must be called before
  iteration and asks the driver to switch the native result into a rewindable state;
  `isBuffered()` reports whether the result can be traversed again. Drivers implement this with
  the extension where one exists:

| Driver | Native buffering |
|---|---|
| mysqli | `mysqli_stmt::store_result()` for an unbuffered statement result, `mysqli_result` buffered by default, `data_seek(0)` to rewind. Unbuffered `use_result` remains one-pass. |
| pgsql | The libpq result is already held in memory; `isBuffered()` reports true and `rewind()` resets the fetch position. |
| PDO | PDO has no general statement rewind API. A PDO result uses a native mechanism where its driver provides one; otherwise `buffer()` throws a named unsupported-buffering exception rather than silently doing nothing or copying rows in userland. |

- Buffering requested at execution time flows through the driver or statement `buffer_results`
  option, for example `PhpDb\Mysql\Statement` calling `store_result()`. Code that previously called
  `$resultSet->buffer()` requests buffering on the `ResultInterface` before wrapping it, or through
  the adapter or driver option. TableGateway and RowGateway expose no ResultSet-level buffering.
- Row mapping runs on each generator pass. `ResultSet`, `ArrayResultSet`, `ObjectResultSet`, and
  `RowPrototypeResultSet` keep their row shapes, and `RowPrototypeResultSet` clones the prototype
  per raw row. `HydratingResultSet` rehydrates on each pass; the old guarantee that a buffered
  pass handed out the same hydrated object instances was a side effect of userland buffering and
  is dropped in 2.0. If identity across passes is required, it is explicit caller or subclass
  memoization, not ResultSet buffering.
- `getFieldCount()` uses `ResultInterface::getFieldCount()` for a driver result source, derives
  from the first row for arrays and other iterables, and does not consume an unbuffered driver
  result to discover it.
- `count()` delegates to the `Countable` data source. Driver results report their native buffered
  row count and throw where the driver cannot count an unbuffered result; arrays count directly.
  A non-countable iterable has no count without consuming it.
- `initialize()` and clone semantics are preserved so TableGateway can keep cloning its result set
  prototype and calling `initialize($result)`.
- The manual iterator state is removed: `$position`, `$sourcePosition`, the derived booleans, and
  the manual `rewind()`, `valid()`, `next()`, `key()`, and `current()` methods. Direct calls to
  those methods on a result set are not part of the 2.0 API; this is a 2.0 major-version change
  and affected callers in phpdb and webware are audited during migration.

### Native row prototype materialization

The native extensions can construct row objects themselves for compatible prototypes. This is an
optional, driver-provided fast path to evaluate and support where possible, not a replacement for
the ResultSet mapping contract:

- PDO: `PDOStatement::setFetchMode(PDO::FETCH_CLASS, $class, $constructorArgs)`. `FETCH_CLASS`
  instantiates a new object per row and calls its constructor. Without a flag, properties are set
  before the constructor runs. `PDO::FETCH_PROPS_LATE` reverses that order, calling the constructor
  before setting properties. `constructorArgs` are passed to the constructor (PHP 8.5 adds named
  argument keys). There is no flag that skips the constructor for a newly fetched `FETCH_CLASS`
  object. `PDO::FETCH_INTO` updates one existing object without constructing it and reuses that
  same instance for every fetch, so it is not a per-row strategy. `PDO::FETCH_OBJ` returns
  `stdClass` and has no custom constructor.
- mysqli and MariaDB through mysqli: `mysqli_result::fetch_object($class, $constructorArgs)`, or
  `mysqli_stmt::get_result()` followed by `fetch_object()` where mysqlnd is available. A new object
  is created per fetch. mysqli has no `FETCH_PROPS_LATE` equivalent: the manual states that
  properties are set before the constructor is called. `constructor_args` are passed to the
  constructor, and since PHP 8.3 non-empty arguments for a class without a constructor throw
  `ValueError`.
- pgsql: `pg_fetch_object($result, $row, $class, $constructorArgs)`. Constructor arguments and
  call order need to be confirmed in the driver spike.

Constraints for this fast path:

- The row prototype is per result set or per table, not per connection. A shared driver serves many
  TableGateway instances with different prototypes, so the prototype must travel with the query's
  statement or result options from the factory layer, never as global driver state.
- Native object fetch assigns columns to properties or constructor arguments. For most prototypes
  `RowPrototypeInterface::populate()` is a thin proxy that stores the row data: `RowGateway` assigns
  `$this->data` and exposes `__set()` delegating to `offsetSet()`. A prototype whose class has
  matching public properties, a `__set()`/`offsetSet()` write path, or matching constructor
  arguments can therefore be populated natively, provided the per-driver spike confirms that the
  extension invokes the property write path (including `__set()`). Compatibility is decided by the
  prototype's shape, not by whether it has a `populate()` method. Prototypes with custom populate
  logic, inaccessible state with no write path, or Laminas Hydrator strategies keep the ResultSet
  mapper. `HydratingResultSet` with an arbitrary hydrator keeps the mapper as well.
- Native fetch creates a new object on every fetch. A natively buffered result stores raw rows, and
  rewinding it re-fetches them into new objects, so this fast path does not restore the old
  cross-pass object identity of `HydratingResultSet`.
- Constructor handling is part of prototype compatibility. The per-result prototype configuration
  carries the class name, constructor arguments, and whether to set `PDO::FETCH_PROPS_LATE` where
  the extension supports it. A prototype whose constructor must run with per-row data, or must not
  run at all, cannot use native fetch; `RowGateway` requires primary key, table, and adapter
  constructor arguments and needs a driver spike to confirm whether repeating those arguments per
  row is safe or whether it stays on the ResultSet mapper.
- Column-to-property mapping differs between extensions: case sensitivity, aliases, typed
  properties, invalid property names, and constructor order and timing need per-driver tests.
- Incompatible prototypes fall back to the existing `mapRow()` path; the driver capability is
  opt-in and reports whether it accepted the prototype. The configuration contract is
  `PhpDb\ResultSet\RowPrototypeConfig` (class name, constructor arguments, `propsLate` flag).
  `AbstractResultSet` carries an optional config; when `initialize()` receives a data source
  implementing `PhpDb\Adapter\Driver\RowPrototypeAwareInterface`, it calls
  `useRowPrototype(RowPrototypeConfig $config): bool`. A true result lets `getIterator()` yield
  driver-returned objects directly instead of calling `mapRow()`; false keeps the mapper. The
  config is supplied per result set or statement from the factory configuration, never as global
  driver state. `RowPrototypeResultSet`, `HydratingResultSet`, and `RowGatewayFeature` pass an
  explicit config only when the developer opts in; otherwise they keep `mapRow()`.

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
| `PhpDb\Sql\TableIdentifier` | schema-aware table identifier produced by the phpdb-owned `PhpDb\SchemaFactory`; implements `TableIdentifierInterface`; accessor contract preserved (section 12.10) |
| `PhpDb\Sql\Ddl\*` | `PhpDb\Sql\Ddl\*` AST nodes rendered by platforms |
| `PhpDb\Sql\Platform\*` | `PhpDb\Sql\Platform\*` strategy and true decorators; driver platforms live in driver packages; `PlatformInterface::getName()` is removed |
| Historical statement facade (`PhpDb\Sql` class with `select()`, `insert()`, `update()`, `delete()`, `prepareStatementForSqlObject()`) | `PhpDb\Sql\QueryBuilder` with `select()`, `insert()`, `update()`, `delete()`, and `compile(SqlInterface): CompiledStatement`; no class named `Sql` is added under `PhpDb\Sql` |
| `PhpDb\Adapter\Platform\PlatformInterface`, `Adapter\Platform\AbstractPlatform`, `Adapter\Platform\Sql92`, driver `AdapterPlatform` classes | removed as legacy classes; this does not remove the standard baseline, which is the SQL:2023 Common Profile (`SqlFeature::CORE` and `SqlFeature::isBaseline()`). The single platform contract is `PhpDb\Sql\Platform\PlatformInterface`; identifier quoting for internals uses `AbstractPlatform::quoteIdentifier(Argument\Identifier)` |
| `PhpDb\Adapter\ParameterContainer` | removed; the single parameter container is `PhpDb\Sql\ParameterContainer` of `Argument\Value` nodes |
| `AdapterInterface::query(string)`, `executeQuery(string)`, `prepareQuery(string)`, `createStatement(?string)`, `getHelpers()`, `ConnectionInterface::execute(string)` | removed; callers use `prepareStatement(CompiledStatement)` or `executeStatement(CompiledStatement)`; `StatementInterface::prepare()` and `execute()` take no SQL or parameter arguments |
| `PhpDb\Container\AbstractAdapterInterfaceFactory`, `AdapterInterfaceFactory`, `PhpDb\Adapter\Platform\PlatformResolver` | retained; each adapter resolves its platform through the resolver, which maps driver class to `PhpDb\<Driver>\Container\SqlPlatformFactory` from the merged `platform_factories` config |
| `PhpDb\ResultSet\*` | retained; `ResultSetInterface` becomes `IteratorAggregate` with generators; `buffer()`, `isBuffered()`, `RowBufferState`, and userland row buffering are removed; manual iterator internals are removed |
| `PhpDb\Adapter\Driver\ResultInterface` | retained as the single buffering contract (`buffer()`, `isBuffered()`); drivers map it to native extension buffering; unsupported native buffering fails explicitly |
| `PhpDb\ResultSet` row prototypes | compatible prototypes, including proxy `populate()` classes such as `RowGateway` where the extension invokes the property write path, may be materialised by native driver fetch (`PDO::FETCH_CLASS`, `mysqli_result::fetch_object`, `pg_fetch_object`) through per-result options; custom populate logic and generic Hydrator configurations keep the ResultSet mapper |
| `PhpDb\TableGateway\*`, `PhpDb\RowGateway\*`, `PhpDb\Feature\FeatureInterface` | retained; gateways compile `PhpDb\Sql\*` AST to `CompiledStatement`; features drop platform-name branching and raw SQL |
| `PhpDb\Metadata\*` and driver `Metadata\Source` | retained; metadata queries are AST-built and compiled; fixed driver catalog fragments use `TrustedSql` inside the driver package; runtime names and values are identifiers and parameters |
| `PhpDb\Adapter\Profiler\Profiler`, `ProfilerInterface`, `ProfilerAwareInterface` | retained; `ProfileShape` records compiled SQL and `ParameterContainer`; Tracy consumers read the same keys |

`phpdb-sql92` is the old conformance platform package and is not migrated; it is not part of the
2.x/3.x line. The SQL standard baseline is the SQL:2023 Common Profile, expressed by
`SqlFeature::CORE` and `SqlFeature::isBaseline()` in the parser platform architecture.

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
- ResultSet generator tests cover single-pass iteration over one-shot sources, repeated passes over
  arrays and natively buffered driver results, second-pass failures on unbuffered sources, row
  shapes per concrete result set, field count, count, and empty sources.
- Driver buffering tests cover `ResultInterface::buffer()` and `isBuffered()` for mysqli
  (`store_result`, `data_seek`), pgsql (in-memory result, position reset), and PDO (native
  mechanism or the named unsupported-buffering exception), plus the `buffer_results` option path.
- Native row prototype tests cover each driver fetch-object path for compatible prototypes,
  including a proxy `populate()` prototype such as `RowGateway` where the extension invokes
  `__set()`/`offsetSet()`, fallback to `mapRow()` for incompatible prototypes, per-result prototype
  isolation on a shared driver, and the documented new-object-per-fetch behavior on buffered
  re-iteration.
- API tests assert `ResultSetInterface` and result set classes expose no `buffer()` or
  `isBuffered()` method and `RowBufferState` no longer exists.
- Retained gateway tests cover TableGateway select/insert/update/delete, RowGateway save/delete,
  FeatureSet hooks, RowGatewayFeature with `RowPrototypeResultSet`, EventFeature, MetadataFeature,
  PrimaryReplicaFeature, and SequenceFeature without any platform-name lookup.
- API tests assert `PlatformInterface` and platform classes expose no `getName()` method and no
  platform-name lookup exists.
- Execution bridge tests assert `AdapterInterface::prepareStatement()`, `executeStatement()`,
  `StatementInterface::prepare()`, `execute()`, and `setParameterContainer()` bind
  `Argument\Value` values using their `TypeInterface` descriptor instances;
  tests assert the removed raw string methods,
  `PhpDb\Adapter\ParameterContainer`, the old `PhpDb\Adapter\Platform\PlatformInterface`,
  `AbstractPlatform`, and `Sql92` classes, and `quoteValue` methods do not exist. API tests assert
  `PhpDb\Adapter\Platform\PlatformResolver` exists.
- Placeholder and literal tests cover positional and named markers, mixed-marker rejection,
  missing and extra bindings, repeated names, placeholder limits, typed literal descriptor and
  payload validation, quote doubling for string literals, and the absence of public literal
  factories.
- Builder string tests cover single-identifier interpretation, rejection of SQL fragments,
  explicit `TableIdentifier` parts, `limit()`/`offset()` lowering to `FETCH FIRST`/`OFFSET`, and
  type errors for runtime strings in expression positions.
- Capability tests cover version detection, explicit override, connection profile facts (MySQL
  modes, MariaDB flavor, SQLite compile options, pgsql extensions), `CORE` versus optional
  `SqlFeature` tagging, and per-driver `maxParameters()`.
- Grammar tests cover every version 1 construct listed in section 8, keyword classification,
  Unicode and quoted identifiers, case preservation, three-part names, single-statement trailing
  token rejection, and `UnsupportedFeatureException` for deferred constructs.
- Metadata tests cover retained metadata objects and each driver source building compiled
  statements, runtime identifier quoting, parameter binding, `MetadataFeature`, and
  `RowGatewayFeature` primary key discovery.
- Profiler tests cover `ProfileShape` SQL and parameters on the compiled execution path and the
  traccio consumer contract.
- Live driver integration tests run against MySQL, MariaDB (when supported by `phpdb-mysql`),
  PostgreSQL, and SQLite on the wslc runtime or CI Docker runners.
- Mago guard rules forbid `Expression`/`Literal`/`TrustedSql` construction outside the parser and
  explicit factory, forbid constructing string literal nodes outside the parser, and forbid
  interpolating values into SQL-bearing constructors.

## 12. Resolved design decisions

The former open gaps are settled as follows. The normative details are in the referenced sections.

### 12.1 Execution bridge and removed legacy interfaces

- `PhpDb\Sql\QueryBuilder` replaces the historical statement facade. It has `select()`, `insert()`,
  `update()`, `delete()`, `compile()`, adapter and table accessors. The historical `Sql` facade is
  not used.
- `AdapterInterface::prepareStatement(CompiledStatement)` returns a prepared
  `Driver\StatementInterface`; `executeStatement(CompiledStatement)` executes it.
  `DriverInterface::createStatement(?CompiledStatement)` stores SQL and parameters.
  `StatementInterface::setParameterContainer(PhpDb\Sql\ParameterContainer)` binds values;
  `prepare()` and `execute()` take no SQL or parameter arguments.
- Removed: `AdapterInterface::query(string)`, `executeQuery(string)`, `prepareQuery(string)`,
  `createStatement(?string)`, `getHelpers()`, `ConnectionInterface::execute(string)`,
  `PhpDb\Adapter\ParameterContainer`, `PhpDb\Adapter\Platform\PlatformInterface`,
  `PhpDb\Adapter\Platform\AbstractPlatform`, `PhpDb\Adapter\Platform\Sql92`, driver
  `AdapterPlatform` classes, and all `quoteValue`, `quoteTrustedValue`, and `getName` platform
  methods.
- Internal identifier quoting uses `AbstractPlatform::quoteIdentifier(Argument\Identifier)` and
  `quoteIdentifierChain(Argument\QualifiedIdentifier)`. Retained container integration classes
  are `AdapterAwareInterface`, `AdapterAwareTrait`, `SchemaAwareInterface`,
  `AdapterInterfaceDelegator`, `TableIdentifierFactory`, `AdapterInterfaceFactory`, and
  `AbstractAdapterInterfaceFactory`.

### 12.2 Placeholders and literals

- `Argument\Placeholder` is the parsed `?` or `:name` marker and holds no value.
  `Argument\Value` is the bound runtime value. Positional and named markers cannot be mixed.
  Named names match `[A-Za-z_][A-Za-z0-9_]*`; missing or extra bindings throw
  `InvalidArgumentException::forParameterBinding()`. Repeated names emit one parameter per
  occurrence in emitted order.
- `CompiledStatement::getParameterContainer()` is a positional `PhpDb\Sql\ParameterContainer` of
  `Argument\Value` nodes; placeholder count equals parameter count and is checked against
  `Capabilities::maxParameters()`.
- `PhpDb\Sql\Literal\TypedLiteral` is the single typed literal node. It wraps a typed value
  representation that is both its `TypeInterface` descriptor and its `ValueInterface` payload;
  parser construction is not public and uses a parser-only factory. `Argument\Literal` keeps
  closed builder factories for `int`, `bool`, `null`, and validated numeric only and produces the
  same typed literal representation. No runtime string literal factory exists. Platforms render
  string literals by doubling single quotes; runtime strings stay `Argument\Value` parameters.
- `Argument\Value` holds the runtime value and an optional `TypeInterface` descriptor instance,
  never a `class-string`. There is no `ParameterType` enum and no driver `ParameterTypeMap`; the
  driver consumes the descriptor directly and normalizes scalar values, `BackedEnum` backing
  values, `Stringable` casts, `DateTimeInterface` formatting, and explicit LOB/binary resources.
  Arrays are not bound as a single parameter; `IN` expansion creates one `Argument\Value` per
  element.

### 12.3 Builder structure strings

- A plain string in an identifying position is one identifier name, quoted whole and never split
  on dots, spaces, operators, or `AS`. Qualified names require the schema-aware `TableIdentifier`
  or `Argument\QualifiedIdentifier` built from parts. Bare `*` is the only wildcard shorthand.
- Expression positions accept AST nodes only. Builder methods do not parse string fragments.
  Developer-authored SQL goes through `ExpressionParser::parseExpression()` or
  `TrustedSql::expression()`; runtime strings in expression positions are rejected unless wrapped
  as `Argument\Value`.
- Array predicates use keys as identifiers and values as `Argument\Value`. `join()` takes a
  predicate or expression node for `ON`; `order()` takes nodes with the global `\SortDirection`
  enum or expression nodes; `group()` and `having()` take nodes.
- `limit()` and `offset()` lower to standard `FETCH FIRST` and `OFFSET` nodes; MySQL and SQLite
  rewriters emit `LIMIT` and `OFFSET` from those nodes.
- Sort direction uses the built-in global `\SortDirection` enum (RFC `enum SortDirection`,
  PHP 8.6, ext/standard; unbacked cases `Ascending` and `Descending`). phpdb ships a verbatim
  conditional polyfill for PHP 8.4.1 to 8.5 loaded by composer `files`; it is deprecated when the
  minimum PHP version reaches 8.6 and removed in the next major. No namespaced duplicate exists.

### 12.4 Metadata

- `PhpDb\Metadata\*` and driver `Metadata\Source` implementations are retained. Metadata queries
  are AST-built and compiled through the adapter platform. Driver-specific catalog fragments are
  fixed `TrustedSql` inside the driver package; runtime names use `Argument\Identifier` and
  runtime values use `Argument\Value`. `MetadataFeature`, `RowGatewayFeature` primary key lookup,
  and `SchemaAwareInterface` continue to use the subsystem.

### 12.5 Profiler

- `Profiler`, `ProfilerInterface`, and `ProfilerAwareInterface` are retained. `ProfileShape`
  contains `sql`, `parameters`, `start`, `end`, and `elapse`; `parameters` is the compiled
  statement's `ParameterContainer`. Profiling hooks sit on the compiled execution path in the
  adapter and driver. traccio `SqlProfilerPanel` keeps the same keys.

### 12.6 Capabilities, version detection, and feature ids

- `PhpDb\Adapter\Platform\PlatformResolver` resolves a platform for a built driver. Driver
  `ConfigProvider` entries register `platform_factories` under `AdapterInterface::class`, mapping
  driver class to `SqlPlatformFactory` class. Both default and named adapter factories use the
  resolver; there is no global platform alias.
- `ServerVersion` comes from explicit `server_version` config, otherwise from connection detection
  (`SELECT VERSION()`, `server_version`/`server_version_num`, `sqlite_version()`), cached on the
  connection. An explicit `capabilities` override is allowed.
- Driver `Capabilities::forConnection(DriverInterface $driver, ServerVersion $version)` inspects
  runtime profile facts. `phpdb-mysql` treats MariaDB as a flavor of its MySQL capability set
  selected from the detected version string. MySQL `sql_mode` differences are normalized by
  deterministic output (backticks, `CONCAT(...)`, quote doubling) rather than capability checks.
- The SQL:2023 Common Profile is the mandatory baseline (`SqlFeature::CORE` and
  `SqlFeature::isBaseline()`, never rejected, every platform supports it). SQL:2023 supplies the
  syntax and feature vocabulary; constructs outside the Profile are optional capability-tagged
  features, including features that some engines support only natively, such as `FILTER`, grouping
  sets, and `MERGE`. Every non-profile AST node is tagged and checked against `Capabilities`;
  `Capabilities` also exposes `maxParameters()`.

### 12.7 Grammar and type coverage

- The version 1 grammar in section 8 includes the standard literals, placeholders, expressions,
  predicates, query clauses, DML forms, and `CAST` types listed there. Core type vocabulary is
  limited to SQL-92 base types; later-edition and vendor type names in DDL and `CAST` resolve
  through the driver-supplied type hook.
- Deferred with named `UnsupportedFeatureException`: `MERGE`, SQL/JSON, `MATCH_RECOGNIZE`,
  SQL/PGQ, `SIMILAR TO`, `TABLE`, `FETCH ... PERCENT`, and SQL/PSM.
- `StatementParser::parse()` takes exactly one statement, optional whitespace, and at most one
  trailing semicolon; any further token throws `ParseException::forTrailingToken()`. Keywords use
  a reserved and non-reserved table. Identifiers preserve spelling and quoted flag; the parser
  does not case-fold or enforce length limits. Three-part qualified names are explicit parts.

### 12.8 Integration testing and CI

- Live integration tests run against MySQL, MariaDB (where `phpdb-mysql` supports it), PostgreSQL,
  and SQLite covering capability profiles, rewriters, prepared binding, native buffering, native
  row prototypes, named adapters, and gateways. Local container runtime is wslc; CI uses Docker.
- Consumer repositories install `php-db/phpdb-qa-tools` as a Composer dev dependency with
  `composer require --dev php-db/phpdb-qa-tools` (`0.1.x-dev`, matching sibling php-db packages)
  to inherit its Mago configuration and PHPUnit template. It is never a runtime dependency.
- All CI is handled by the reusable workflow in `php-db/phpdb-qa-tools`. Consumer repositories
  keep only a thin caller workflow that invokes it; Mago format, lint, analyze, and guard, the
  PHPUnit test jobs, coverage, infection, and database service setup are owned by qa-tools. The
  Mago version is pinned in qa-tools' `mago.toml`, workflow input default, and documentation, and
  is bumped there by PR (currently 1.70.1). Consumers do not pin Mago or define repo-local CI
  steps.

### 12.9 Errors, backward compatibility, and packaging

- Exception hierarchy: `PhpDb\Sql\Exception\ExceptionInterface`, `RuntimeException`,
  `InvalidArgumentException`, `ParseException` (with `SourceSpan`), and
  `UnsupportedFeatureException` (with `SqlFeature` and optional platform and span) in the SQL
  layer; `PhpDb\Adapter\Exception\InvalidQueryException` and existing adapter exceptions retain
  driver SQLSTATE and error codes. Driver errors are not wrapped as parser errors.
- The 2.0 removal list is: `quoteValue`, `quoteTrustedValue`, platform `getName`, all adapter and
  connection raw SQL string methods, `getHelpers()`, the old
  `PhpDb\Adapter\Platform\PlatformInterface`, `PhpDb\Adapter\Platform\AbstractPlatform`, and
  `PhpDb\Adapter\Platform\Sql92` classes, `PhpDb\Adapter\ParameterContainer`,
  `ResultSet::buffer()`, `ResultSet::isBuffered()`,
  `RowBufferState`, direct ResultSet `Iterator` methods, and the historical `Sql` facade
  class. `docs/migration.md` records every removal with its replacement before release.
- Packaging: the 2.0 `php-db/phpdb` package has `PhpDb\` mapped to `src/`, requires PHP 8.4.1+,
  `laminas/laminas-servicemanager`, and `laminas/laminas-stdlib`; it suggests
  `laminas/laminas-hydrator` for `HydratingResultSet` and `laminas/laminas-eventmanager` for
  `EventFeature`. Driver packages require `php-db/phpdb` 2.x. `phpdb-parser` is R&D only and is
  not published.

### 12.10 Table identifiers, `SchemaInterface`, and `SchemaFactory`

- Schema support is implemented in phpdb-parser R&D as php-db-owned code under `PhpDb\` and is
  carried into `php-db/phpdb` 2.0. After that migration webware drops its copies and consumes the
  php-db implementation. No webware package appears in php-db `require`, `require-dev`, or test
  imports.
- `PhpDb\SchemaInterface` is a marker for string-backed enums whose case values are unprefixed
  table names and whose `NAME` constant is the shared schema identifier, with an empty string
  meaning the connection default.
- `PhpDb\SchemaFactory` resolves call-time and configured prefix, separator, schema, and backup
  overrides and returns `PhpDb\Sql\TableIdentifierInterface` (`TableIdentifier` is the concrete
  implementation) for use by `QueryBuilder`, `Select`, `Insert`, `Update`, `Delete`,
  `TableGateway`, `RowGateway`, and DDL. Configuration accepts only the seven documented keys with
  non-empty string values or string maps; unknown keys, empty values, and non-string enum case
  values throw `PhpDb\Sql\Exception\InvalidArgumentException`. `Psl\Type` is not carried into
  php-db because of `CON-004`.
- `PhpDb\Sql\TableIdentifier` is the schema-aware identifier produced by `SchemaFactory`. It
  preserves the accessors used by `SchemaFactory` and consumers: `getTable()`, `getSchema()`,
  `getPrefix()`, `getSeparator()`, `getUnprefixedTable()`, `getTableAndSchema()`, and the
  `SEPARATOR` default. No identifier class splits dotted strings.
- `PhpDb\Sql\TableIdentifierInterface` is the type hint used by AST nodes, builders, and gateways.
  `PhpDb\Sql\ExpressionInterface`, extending `SqlInterface`, marks value-producing expression
  nodes.
- Tests cover factory precedence and validation, and identifiers produced by `SchemaFactory`
  flowing through `Select` compilation without string splitting using phpdb classes only. The
  QueryBuilder, gateway, and DDL flows join that coverage when those components land.

### 12.11 SQL type vocabulary

- `PhpDb\Sql\TypeInterface` at the root is the single contract for SQL data types. It stands
  alone and does not extend `SqlInterface`. One vocabulary serves DDL column declarations,
  `CAST` targets, typed literals, typed value representations, and bound-value descriptors.
- Core `PhpDb\Sql\Type\*` descriptors are the 15 SQL-92 distinct base data types named in
  ISO/IEC 9075:1992 clause 4.1, with attributes from clause 6.1: `Character` (CHARACTER, CHAR),
  `Varchar` (CHARACTER VARYING, VARCHAR), `Bit` (BIT), `BitVarying` (BIT VARYING), `Numeric`
  (NUMERIC), `Decimal` (DECIMAL, DEC), `Integer` (INTEGER, INT), `SmallInteger` (SMALLINT),
  `Floating` (FLOAT), `Real` (REAL), `DoublePrecision` (DOUBLE PRECISION), `Date` (DATE), `Time`
  (TIME), `Timestamp` (TIMESTAMP), and `Interval` (INTERVAL) with `IntervalQualifier`.
- SQL-92 type modifiers are descriptor attributes, not extra base types. `CHARACTER SET`,
  including the `NATIONAL CHARACTER` and `NATIONAL CHARACTER VARYING` syntax, is an attribute of
  `Character` and `Varchar`; clause 4.2 states that NATIONAL CHARACTER and NATIONAL CHARACTER
  VARYING are represented as CHARACTER and CHARACTER VARYING with a national character set.
  `WITH TIME ZONE` is an attribute of `Time` and `Timestamp`. National and time zone variants do
  not get separate core type classes.
- Later-edition and vendor types are not in core. Driver packages define
  `PhpDb\<Driver>\Sql\Type\*` classes implementing `PhpDb\Sql\TypeInterface` for them, for
  example `Boolean`, `Json`, `BigInteger`, large objects, binary types, and vendor types.
  SQL-92 has no BOOLEAN data type, no general boolean literal, and defines BIT and BIT VARYING
  rather than BINARY and BINARY VARYING.
- Descriptors carry declaration attributes: `Varchar(length, characterSet)`,
  `Character(length, characterSet)`, `Decimal(digits, scale)`, `Floating(precision)`,
  `Time(precision, withTimeZone)`, `Timestamp(precision, withTimeZone)`,
  `Interval(qualifier, leadingPrecision, fractionalPrecision)`, and so on. Construction is
  standard PHP: public constructors assign attributes and validate them through property hooks
  (positive lengths, positive decimal digits, `0 <= scale <= digits`, non-negative fractional
  seconds precision, interval qualifier precision rules). Static named constructors and
  namespace functions were considered and rejected. A known-type registry is added only if it
  becomes a must-have, and then as a backed string enum whose case values are the type class
  names, so `tryFrom()` is the membership check and `cases()` drives exhaustiveness tests.
- The PHP minimum is 8.4.1 because constrained attributes use property hooks. `Type\*` and
  `Value\*` classes are non-final classes and do not use the `readonly` keyword; hooked
  properties cannot be readonly, and a non-readonly class cannot extend a readonly class.
  Externally immutable state is expressed with `public protected(set)` properties. Driver
  subclasses can redeclare and override those hooked properties, which is why the constraint
  classes remain open. Classes with no downstream validation may be left non-final or closed
  with `final` later.
- Validation lives directly in the property `set` hook. There is no `validateLength()` or
  other validation helper method. An overriding hook replaces the parent hook rather than
  calling it implicitly, so a driver subclass redeclaring a hooked property must carry the
  complete range validation inline. For example:

```php
class Varchar implements TypeInterface
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw InvalidArgumentException::forInvalidTypeLength('CHARACTER VARYING', $length);
            }

            $this->length = $length;
        }
    }

    public protected(set) ?string $characterSet;

    public function __construct(int $length, ?string $characterSet = null)
    {
        $this->length        = $length;
        $this->characterSet = $characterSet;
    }
}

// PhpDb\Mysql\Sql\Type\Varchar
final class Varchar extends \PhpDb\Sql\Type\Varchar
{
    public protected(set) int $length {
        set(int $length) {
            if (1 > $length) {
                throw \PhpDb\Sql\Exception\InvalidArgumentException::forInvalidTypeLength(
                    'CHARACTER VARYING',
                    $length,
                );
            }

            if (65_535 < $length) {
                throw \PhpDb\Sql\Exception\InvalidArgumentException::forInvalidTypeLength(
                    'VARCHAR',
                    $length,
                );
            }

            $this->length = $length;
        }
    }
}
```

- `PhpDb\Sql\ValueInterface` at the root is the typed payload contract. Value classes are
  non-final, extend the matching `Type\*` descriptor, inherit `TypeInterface`, and implement
  `ValueInterface`: for example `Value\Varchar extends Type\Varchar implements ValueInterface`,
  and a driver `Value\Boolean extends Type\Boolean implements ValueInterface`. A value class
  adds `getValue()`. A driver value subclass may redeclare the `$value` property with a
  `public protected(set) string $value { set(string $value) { ... } }` hook to validate the
  payload against inherited attributes such as `$this->length`. `Type\*` remains the bare
  declaration for DDL columns and `CAST` targets; `Value\*` is the typed payload representation.
- Per-type `Column\*` classes are not part of this layer by default. A DDL column composes a
  name, a `TypeInterface` descriptor, and constraints; grouped column behavior is supplied by
  traits where sharing is needed. A `Column\* extends Type\*` subclass is added only if a
  concrete typed-column requirement appears.
- `Argument\Value` holds the runtime value and an optional `TypeInterface` descriptor instance,
  never a `class-string`. The descriptor tells the driver what the PHP value cannot convey,
  such as binary versus text or LOB streaming, without inventing declaration attributes. There
  is no `ParameterType` enum and no `ParameterTypeMap`; the driver reads the descriptor directly
  and normalizes scalar values, `BackedEnum` backing values, `Stringable` casts,
  `DateTimeInterface` formatting, and explicit LOB/binary resources. A descriptor never emits
  SQL or a `CAST`.
- `AbstractPlatform` has no concrete `Type\*` imports and does no type name or typed-literal
  rendering. The concrete `Platform` holds the SQL-92 reference renderings; driver `Platform`
  classes own their vendor type names, typed literal syntax, and rendering for their own `Type\*`
  classes. Parser resolution of extra type names in DDL and `CAST` requires a driver-supplied
  type-name resolution hook; core resolves the SQL-92 base type grammar.
- `Psl\Type` is not adopted by this layer: its types validate PHP runtime values and carry no
  SQL declaration attributes. The PHP minimum is 8.4.1 for property hooks and `CON-004` (no
  runtime dependency outside PHP core) stands.

## 13. Open builder seams for decision

These seams were recorded during the builder DX review. They are open questions, not normative
decisions. The inheritance-based `Value\*` model and the requirement that `Expression` remain
publicly usable are constraints on these decisions, not options.

- **SEAM-001: Public builder surface.** Decide whether the 2.0 public builder is the AST-first
  `QueryBuilder` surface or borrows the proven phpdb builder surface on the new internals.
  Explicit multi-table AST code is acceptable and already matches existing usage, so node
  construction itself is not a blocker. Either surface keeps typed argument nodes and the
  injection boundary.
- **SEAM-002: Qualified column construction.** Plain strings are whole identifiers and dotted
  strings are never split. Decide whether to add an explicit-parts helper such as
  `QualifiedIdentifier::fromParts('users', 'id')` or a table-scoped column helper, or require
  manual `Identifier` composition.
- **SEAM-003: Table aliases.** Decide how aliases are expressed on `from()` and `join()`: an
  explicit alias object or parameter, the historical alias-keyed array form, or no alias in the
  builder.
- **SEAM-004: Ordering with `SortDirection`.** Decide the shape for pairing a qualified
  expression with a direction. The current `order()` accepts string keys mapped to
  `SortDirection` or bare expression nodes, not `(qualified expression, direction)` pairs.
- **SEAM-005: Predicate ergonomics.** Decide whether to add fluent predicate or closure helpers
  for `>=`, `BETWEEN`, `LIKE`, `OR`, and similar conditions, and ensure `where()`, `group()`,
  and `having()` share the same vocabulary. Array `where()` currently covers equality, null, and
  `IN` only.
- **SEAM-006: Join conditions.** Decide how everyday `ON` predicates are expressed without
  manual node trees: a fluent predicate helper, a parsed expression, or an explicit trusted
  expression fragment.
- **SEAM-007: Builder table binding.** Define how a table supplied to `QueryBuilder` applies to
  `select()`, `insert()`, `update()`, and `delete()`, how `from()` interacts with `setTable()`,
  and what `hasTable()` means for each statement type.
- **SEAM-008: Execution convenience.** Decide whether to add a terminal convenience for
  `compile()` plus `executeStatement()` while keeping driver execution restricted to
  `CompiledStatement`.
- **SEAM-009: Public `Expression` construction.** Keep `Expression` publicly usable. Decide its
  trust model: public trusted raw node, parsed expression AST with bound arguments, or both.
  Values enter only through typed arguments and placeholders. The same question applies to any
  raw `Literal` node retained in the public API.
