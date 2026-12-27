# phpdb-parser

Private R&D repository for `php-db/phpdb-parser`, a viability prototype of the SQL:2023 parser,
AST and platform compilation layer for php-db 2.0.

**Status:** planning and R&D. The prototype currently contains the package skeleton and tooling,
the exception hierarchy and value types, the SQL type vocabulary (`TypeInterface`, `ValueInterface`,
`Type\*`, and `Value\*`), the node model (identifiers, placeholders, bound values with optional `TypeInterface`
descriptors, builder literals producing the parser typed literal node, and the `TrustedSql`
raw-SQL boundary), `CompileContext`, and a standard platform that compiles a SELECT prototype
subset (columns, from, where, predicate nodes, order, limit, offset) with bound parameters. There is no lexer or parser yet, and the platform is
not wired into the driver packages. This repository is a sandbox: design, names, and
package layout may change freely until viability is proven. It is not published and offers no
API stability. Once viable, the code migrates into `php-db/phpdb` on its 2.0 branch (`2.0.x`)
with git history preserved, and the required changes are made there. This repository is not the
final home.

## Documents

- [Architecture draft](docs/architecture.md): package boundaries, namespace, contracts, the
  injection invariant, and the responsibilities of each driver package.
- [Implementation plan](plan/architecture-sql-parser-1.md): phased, task-level plan for version 1.

## At a glance

- Package: R&D in `php-db/phpdb-parser`; final 2.0 delivery is the single `php-db/phpdb` package
  on branch `2.0.x` with `PhpDb\` mapped to `src/`. `phpdb-parser` is not published.
- CI and QA tooling: `php-db/phpdb-qa-tools` is installed as a Composer dev dependency
  (`composer require --dev php-db/phpdb-qa-tools`, `0.1.x-dev`), never a runtime dependency. All
  CI is delegated to its reusable workflow; this repository keeps only a thin caller workflow.
  Mago is pinned and bumped in `phpdb-qa-tools` (currently 1.70.1), not here.
- Namespace: `PhpDb\Sql\`, the historical namespace carried into the 2.0 core.
- Target: phpdb 2.0 and the 3.0 line. There is no compatibility bridge; 0.6.x and 2.0 classes do
  not coexist.
- Input: standard SQL syntax through SQL:2023. Dialect SQL is output only and is not parsed back.
  SQL-92 core (`SqlFeature::CORE`) is the conformance baseline every platform must render; newer
  standard constructs are optional, capability-tagged features.
- Output: `CompiledStatement` containing platform SQL text and a positional `ParameterContainer`
  of `Argument\Value` nodes. Execution goes through `AdapterInterface::prepareStatement()` and
  `executeStatement()`; `StatementInterface::prepare()` and `execute()` take no SQL arguments.
- Facade: `PhpDb\Sql\QueryBuilder` replaces the historical statement facade; no class repeats the
  `Sql` namespace segment.
- Placeholders: `Argument\Placeholder` is the parsed marker and holds no value; `Argument\Value`
  is the bound runtime value. `Literal\TypedLiteral` is the single parser-created typed literal
  node, wrapping a typed `Value\*` representation that is also its `TypeInterface` descriptor and
  decoded payload; runtime code cannot construct it. `Argument\Literal` exposes only closed `int`, `bool`, `null`, and validated numeric
  factories and produces that same typed literal representation.
- SQL types: `PhpDb\Sql\TypeInterface` at the root is the single contract for SQL data types.
  Core `PhpDb\Sql\Type\*` descriptors are the 15 SQL-92 base types only (`Character`, `Varchar`,
  `Bit`, `BitVarying`, `Numeric`, `Decimal`, `Integer`, `SmallInteger`, `Floating`, `Real`,
  `DoublePrecision`, `Date`, `Time`, `Timestamp`, and `Interval`). National character syntax is
  a character set attribute on `Character` and `Varchar`; `WITH TIME ZONE` is an attribute on
  `Time` and `Timestamp`. Later-edition and vendor types live in driver packages as
  `PhpDb\<Driver>\Sql\Type\*` implementing `TypeInterface`. `Type\*` and `Value\*` classes are
  non-final classes using PHP 8.4 property hooks with `public protected(set)` properties:
  validation lives directly in each `set` hook, and driver subclasses override a hooked property
  with the complete range validation inline. `Value\*` classes extend the matching type, inherit
  `TypeInterface`, and implement `ValueInterface` with a typed payload. DDL columns compose a
  name, a `TypeInterface`, and constraints; per-type `Column\*` subclasses are not part of core.
  `Argument\Value` carries an optional `TypeInterface` descriptor instance, never a class-string.
  `ParameterType` and `ParameterTypeMap` are removed.
- Builder strings: identifying positions are one identifier quoted whole; expression positions
  accept AST nodes only. Qualified names use explicit identifier parts. `PhpDb\Sql\TableIdentifier`
  is transitional. `PhpDb\SchemaInterface` and `PhpDb\SchemaFactory` migrate from
  `webware/webware-phpdb` into `php-db/phpdb` 2.0, after which webware drops its copies and
  consumes phpdb. php-db takes no dependency on any webware package; type hints use a schema-aware
  table identifier contract.
- PHP support: 8.4.1, 8.5, and 8.6.
- Sort direction uses the built-in global `\SortDirection` enum (RFC `enum SortDirection`, PHP
  8.6, cases `Ascending` and `Descending`). PHP 8.4.1 to 8.5 gets a verbatim conditional polyfill
  loaded by composer `files`; it is deprecated when the minimum PHP version reaches 8.6.
- Platform strategy: `PhpDb\Sql\Platform\PlatformInterface` (`getCapabilities()` and `compile()`,
  deliberately no `getName()`), implemented in each driver package as `PhpDb\Mysql\Sql\Platform`,
  `PhpDb\Pgsql\Sql\Platform`, and `PhpDb\Sqlite\Sql\Platform`. `AbstractPlatform` renders AST
  structure only and imports no concrete `Type\*`; the concrete core `Platform` holds SQL-92
  reference type and typed-literal renderings, and driver platforms extend it to own their type
  names, typed literal syntax, and driver `Type\*` renderings.
- Driver packages own their root namespaces: `phpdb-mysql` is `PhpDb\Mysql\*`, `phpdb-pgsql` is
  `PhpDb\Pgsql\*`, `phpdb-sqlite` is `PhpDb\Sqlite\*`.
- PDO drivers: PHP 8.4.1 ships the platform-specific `Pdo\Mysql`, `Pdo\Pgsql`, and `Pdo\Sqlite`
  subclasses. Driver PDO connections hold the typed subclass, factories construct it directly or
  via `PDO::connect()`, and `platform_factories` maps both the phpdb driver class and the
  matching `Pdo\*` class. Driver-specific methods remain in the driver package; the full
  inventory is in the architecture driver contract.
- Named adapters (`ReadAdapter`, `WriteAdapter`) remain the only named entry point, provided by
  phpdb's adapter abstract factory; each named adapter owns its driver and platform.
- Retained in phpdb 2.0 core: TableGateway, RowGateway, ResultSet, Metadata, the Profiler, and
  the Feature system (`PhpDb\Feature\FeatureInterface`, `TableGateway\Feature\*`,
  `RowGateway\Feature\*`). Gateways compile the new `PhpDb\Sql\*` AST through
  `PlatformInterface::compile()`.
- Platform resolution: `PhpDb\Adapter\Platform\PlatformResolver` maps driver class to
  `PhpDb\<Driver>\Container\SqlPlatformFactory` from the merged `platform_factories` config.
  `ServerVersion` comes from `server_version` config or connection detection; capabilities also
  inspect connection profile facts. Driver `ConfigProvider` entries never register a global
  `PlatformInterface` alias.
- ResultSet is refactored to `IteratorAggregate` with generators and no userland buffering.
  `RowBufferState` is removed; buffering is owned by `PhpDb\Adapter\Driver\ResultInterface` and
  implemented by each driver's native extension.
- Native row prototype materialization is planned as an opt-in driver capability for prototypes
  the extension can populate (PDO `FETCH_CLASS` with `constructorArgs` and optional
  `PDO::FETCH_PROPS_LATE`, mysqli `fetch_object` with constructor order fixed to
  properties-before-constructor, pgsql `pg_fetch_object`), including proxy `populate()` classes
  such as `RowGateway` where the property write path is invoked; custom populate logic, constructor
  constraints, and Hydrator strategies keep ResultSet mapping, and cross-pass object identity is
  not restored.
- Security invariant: no PHP value can reach compiled SQL text. Runtime values are always bound
  parameters.

## License

BSD-3-Clause. See [LICENSE](LICENSE).
