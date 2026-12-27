---
goal: Prove the phpdb-parser design viable as R&D in this repository, then migrate the proven SQL:2023 parser, AST, and platform compilation layer into php-db/phpdb branch 2.0.x with history preserved
version: 1.0
date_created: 2026-12-26
last_updated: 2026-12-27
owner: php-db
status: 'Planned'
tags: [architecture, feature, parser, sql, security]
---

# Introduction

![Status: Planned](https://img.shields.io/badge/status-Planned-blue)

This plan is R&D for phpdb 2.0 in the private `php-db/phpdb-parser` repository. The repository is a
viability sandbox: design, names, and package layout may change direction freely, and nothing is
published or promised as stable API. The goal is to prove the greenfield SQL layer viable: lexer,
parser, AST, builder API, platform compilation contract, standard SQL renderer, and capability
model. The mandatory conformance floor is the SQL:2023 Common Profile defined in
[docs/sql-2023-baseline.md](../docs/sql-2023-baseline.md); constructs outside the profile are
optional capability-tagged features, and SQL:2023 remains the accepted syntax surface and feature
vocabulary. SQL-92 is not the baseline. The former `PhpDb\Sql\*` classes are redesigned
here as the AST and builder model. The 0.6.x builder, the old decorator platform, and
`phpdb-sql92` are not carried forward.
There is no compatibility bridge. Dialect packages supply the per-driver platform strategy.

When viability is proven and `php-db/phpdb` 1.0 has been cut, Phase 8 migrates the code and its
git history into `php-db/phpdb` branch `2.0.x`. Migration must not happen before the 1.0 cut so
1.0 maintenance is not mixed with the 2.0 SQL rewrite; a `2.0.x` branch may exist beforehand as an
inactive placeholder. Final paths, composer and autoload layout, core integration, and driver
changes are made in that branch, preserving the history of both repositories.

The governing design is in [docs/architecture.md](../docs/architecture.md), and the formal
standard baseline is in [docs/sql-2023-baseline.md](../docs/sql-2023-baseline.md). Every task
below maps to those documents.

## 1. Requirements & Constraints

- **REQ-001**: The working R&D package is `php-db/phpdb-parser`, PSR-4 root namespace `PhpDb\Sql\`,
  requiring PHP `~8.4.1 || ~8.5.0 || ~8.6.0`. The final 2.0 delivery is the single `php-db/phpdb`
  package on branch `2.0.x`, with `PhpDb\` mapped to `src/`; `phpdb-parser` is not published.
- **REQ-002**: The package owns the migrated `PhpDb\Sql\*` classes (`Select`, `Insert`, `Update`,
  `Delete`, `Combine`, `Expression`, `Literal`, `TableIdentifier`, `Argument\*`, `Predicate\*`,
  `Ddl\*`), `Lexer`, `StatementParser`, `ExpressionParser`, the fluent AST builder API,
  `PlatformInterface`, `AbstractPlatform`, `CompiledStatement`, `ParameterContainer`,
  `Capabilities`, and `SqlFeature`.
- **REQ-003**: Parser input is standard SQL syntax through SQL:2023 only; dialect SQL is output
  only and is never parsed back. The SQL:2023 Common Profile (`docs/sql-2023-baseline.md`) is the
  mandatory conformance baseline every platform must render natively or by deterministic rewrite;
  constructs outside the Profile are optional `SqlFeature` features that a platform supports,
  rewrites, or rejects via `Capabilities`. The broader SQL:1999 through SQL:2023 syntax remains
  accepted as capability-tagged surface.
- **REQ-004**: Compilation output is `CompiledStatement`, carrying SQL text with placeholders and a
  positional `ParameterContainer`. The new adapter path prepares and executes it.
- **REQ-005**: Driver packages each own their root namespace: `phpdb-mysql` supplies
  `PhpDb\Mysql\*`, `phpdb-pgsql` supplies `PhpDb\Pgsql\*`, and `phpdb-sqlite` supplies
  `PhpDb\Sqlite\*`. Each supplies `PhpDb\<Driver>\Sql\Platform`,
  `PhpDb\<Driver>\Sql\Capabilities`, rewriters, `PhpDb\<Driver>\Sql\Type\*` and
  `PhpDb\<Driver>\Sql\Value\*` for later-edition and vendor types, and
  `PhpDb\<Driver>\Container\SqlPlatformFactory` registered in `PhpDb\<Driver>\ConfigProvider` so
  phpdb resolves a platform per adapter. Driver platforms extend the concrete core `Platform`
  and own their type names, typed literal syntax, and rendering for their own `Type\*` classes.
  PDO connections use the PHP 8.4 platform-specific `Pdo\*` subclasses per REQ-030. Driver
  packages do not register a global `PhpDb\Sql\Platform\PlatformInterface::class` alias.
  Shared contracts and SQL-92 base types live only in `PhpDb\Sql\*`.
- **REQ-006**: During R&D the package has no runtime dependency on `php-db/phpdb` or on any driver
  package. It is a standalone viability prototype; final package layout and integration are
  decided at migration into the phpdb `2.0.x` branch.
- **REQ-007**: Historical PhpDb names are retained at the `PhpDb\Sql\` root: `Select`, `Insert`,
  `Update`, `Delete`, `Combine`, `TableIdentifier`, `Expression`, `Literal`, `Predicate\*`,
  `Argument\*`, `Ddl\*`, `PlatformInterface`, `AbstractPlatform`, `PlatformDecoratorInterface`.
  `SqlFeature`, `CompiledStatement`, `Lexer`, `StatementParser`, `ExpressionParser`,
  `QueryBuilder`, `Argument\Placeholder`, `Literal\TypedLiteral`, `TypeInterface`,
  `ValueInterface`, `Type\*`, and `Value\*` are new. No class named `Sql` in the `PhpDb\Sql`
  namespace is created.
- **REQ-008**: Version 1 grammar is the exact scope in `docs/architecture.md` section 8,
  including the expanded expressions, predicates, literals, query clauses, DML forms, and `CAST`
  type forms listed there; deferred constructs throw `UnsupportedFeatureException`.
- **REQ-009**: There is no compatibility bridge and no shim accepting 0.6.x SQL objects. The 0.6.x
  and 2.0 lines are not mixed; a 2.0 install has one implementation of `PhpDb\Sql\*`, supplied by
  the parser code eventually migrated into phpdb.
- **REQ-010**: Once viability is proven and `php-db/phpdb` 1.0 has been cut, migrate the parser
  code and its git history into `php-db/phpdb` branch `2.0.x` (reusing or recreating the placeholder
  branch after the 1.0 cut). Final paths, composer and autoload layout, removal of the old SQL
  classes, and integration changes are applied in that branch.
- **REQ-011**: Named adapters are supported in 2.0 through the retained
  `PhpDb\Container\AbstractAdapterInterfaceFactory` registered in `PhpDb\ConfigProvider` under
  `abstract_factories`, with entries under `PhpDb\ConfigProvider::NAMED_ADAPTER_KEY` (`adapters`).
  Each named adapter builds its own driver and its own platform, resolved through
  `PhpDb\<Driver>\Container\SqlPlatformFactory` for that adapter's driver and `ServerVersion`. This is the
  supported mechanism for splitting read and write adapters, including use from webware message
  bus handlers that resolve `ReadAdapter` and `WriteAdapter` by service name.
- **REQ-012**: `PhpDb\Sql\Platform\PlatformInterface` has no `getName()` and no platform class
  exposes a platform name. Platform identity is never a lookup key. The only named entry point in
  the architecture is the named adapter service name from REQ-011.
- **REQ-013**: In phpdb 2.0 core, retain `PhpDb\TableGateway\*`, `PhpDb\RowGateway\*`,
  `PhpDb\ResultSet\*`, `PhpDb\Metadata\*`, the Profiler (`PhpDb\Adapter\Profiler\*`), and the
  Feature system (`PhpDb\Feature\FeatureInterface`, `PhpDb\TableGateway\Feature\*`,
  `PhpDb\RowGateway\Feature\*`) with their historical namespaces. Gateways compile migrated
  `PhpDb\Sql\*` AST nodes through `PlatformInterface::compile()` to `CompiledStatement` and
  execute through the driver. No retained class reads `PlatformInterface::getName()` or builds
  raw SQL by string concatenation.
- **REQ-014**: Refactor `PhpDb\ResultSet\*` to generators and remove userland buffering.
  `ResultSetInterface` extends `IteratorAggregate` and `Countable`; `AbstractResultSet` yields
  `mapRow()` rows from a fresh generator and stores no rows. Remove `buffer()`, `isBuffered()`,
  `RowBufferState`, `$bufferedRows`, `HOLDS_MAPPED_ROWS`, the manual `Iterator` state and methods.
  Preserve `initialize()`, clone, `getFieldCount()`, `toArray()`, `getDataSource()`, `count()`
  delegation, and per-set row shapes. Replayability is a property of the data source.
- **REQ-015**: Buffering is owned by `PhpDb\Adapter\Driver\ResultInterface`, not ResultSet.
  `buffer(): void` and `isBuffered(): bool` are the single buffering contract. Drivers map them to
  native extension buffering: mysqli `store_result()` and `data_seek(0)`, pgsql in-memory result
  with fetch-position reset, PDO through a native mechanism where its driver provides one or a
  named unsupported-buffering exception otherwise. There is no userland array fallback.
  `buffer_results` flows through driver and statement options.
- **REQ-016**: Support native row prototype materialization where a driver extension provides
  it: PDO `FETCH_CLASS` with `constructorArgs` and optional `PDO::FETCH_PROPS_LATE`
  (constructor before properties; without it properties are set before the constructor),
  `mysqli_result::fetch_object()` with class and constructor arguments (mysqli always sets
  properties before calling the constructor and has no props-late flag), and
  `pg_fetch_object()`. `PhpDb\ResultSet\RowPrototypeConfig` carries class name, constructor
  arguments, and the props-late choice per result or statement. `AbstractResultSet::initialize()`
  calls `PhpDb\Adapter\Driver\RowPrototypeAwareInterface::useRowPrototype(RowPrototypeConfig): bool`
  when supported; true yields driver objects directly, false falls back to `mapRow()`. It is
  opt-in for compatible prototype shapes, including proxy `populate()` classes such as
  `RowGateway` whose `__set()` delegates to `offsetSet()` where the extension invokes the property
  write path. Custom populate logic, inaccessible state, incompatible constructors, and generic
  Laminas Hydrator configurations keep `mapRow()`. It does not restore cross-pass object identity.
- **REQ-017**: `PhpDb\Sql\QueryBuilder` replaces the historical statement facade. The execution
  bridge is `AdapterInterface::prepareStatement(CompiledStatement)`,
  `executeStatement(CompiledStatement)`, and `createStatement(?CompiledStatement)` returning
  `Driver\StatementInterface`; `StatementInterface::setParameterContainer(PhpDb\Sql\ParameterContainer)`,
  `prepare()`, and `execute()`. Remove all raw string execution methods, `getHelpers()`,
  the old `PhpDb\Adapter\Platform\PlatformInterface`, `AbstractPlatform`, and `Sql92` classes,
  `PhpDb\Adapter\ParameterContainer`, `quoteValue`/`quoteTrustedValue`, and platform `getName()`;
  see `docs/architecture.md` section 12.1.
- **REQ-018**: Placeholders are `Argument\Placeholder` markers with no value; `Argument\Value` is
  a bound runtime value carrying an optional `TypeInterface` descriptor instance, never a
  `class-string`. Mixing positional and named markers throws `ParseException`; missing or extra
  bindings throw `InvalidArgumentException::forParameterBinding()`; repeated names emit one
  parameter per occurrence. `PhpDb\Sql\Literal\TypedLiteral` is the single parser-created typed
  literal node, wrapping a `(TypeInterface&ValueInterface)` value representation that supplies
  both its SQL type descriptor and decoded payload; parser construction is not public. `Argument\Literal` exposes closed `int`, `bool`, `null`, and validated numeric
  factories only and produces the same typed literal representation. String literals render by
  quote doubling and runtime strings remain parameters. Drivers consume the `TypeInterface`
  descriptor directly; there is no `ParameterType` enum and no `ParameterTypeMap`. Drivers bind
  scalars, `BackedEnum` backing values, `Stringable`, `DateTimeInterface`, and explicit LOB/binary
  resources. Arrays expand at the `IN` builder, not in binding.
- **REQ-019**: Builder identifying strings are one identifier quoted whole; qualified names use
  explicit `TableIdentifier` or `Argument\QualifiedIdentifier` parts; `*` is the only wildcard
  shorthand. Expression positions accept AST nodes only and never parse string fragments;
  developer SQL goes through `ExpressionParser::parseExpression()` or `TrustedSql::expression()`.
  Array predicate keys are identifiers and values are `Argument\Value`. `join()` takes predicate
  or expression nodes; `order()` takes nodes with the global `\SortDirection` enum or expression
  nodes; `group()` and `having()` take nodes. `limit()` and `offset()` lower to standard
  `FETCH FIRST` and `OFFSET` nodes.
- **REQ-020**: Retain `PhpDb\Metadata\*` and driver `Metadata\Source`; metadata queries are
  AST-built and compiled, fixed driver catalog fragments use `TrustedSql` inside the driver
  package, runtime names and values are identifiers and parameters. `MetadataFeature`,
  `RowGatewayFeature` primary key lookup, and `SchemaAwareInterface` use this subsystem.
- **REQ-021**: Retain `Profiler`, `ProfilerInterface`, and `ProfilerAwareInterface`;
  `ProfileShape` carries `sql`, `parameters` (compiled `ParameterContainer`), `start`, `end`, and
  `elapse`; profiling hooks sit on the compiled execution path and traccio `SqlProfilerPanel`
  keeps the same keys.
- **REQ-022**: Platform resolution goes through `PhpDb\Adapter\Platform\PlatformResolver`:
  driver `ConfigProvider` contributes `platform_factories` under `AdapterInterface::class`
  mapping driver class to `PhpDb\<Driver>\Container\SqlPlatformFactory`; both default and named
  adapter factories use the resolver. `ServerVersion` comes from `server_version` config or
  connection detection (`SELECT VERSION()`, `server_version`/`server_version_num`,
  `sqlite_version()`) cached on the connection; `capabilities` may override. Driver
  `Capabilities::forConnection()` inspects runtime facts; `phpdb-mysql` handles MariaDB as a
  capability flavor from the version string; MySQL `sql_mode` differences are normalized by
  deterministic output. `SqlFeature::CORE` and `SqlFeature::isBaseline()` define the mandatory
  SQL:2023 Common Profile baseline; every non-profile construct is an optional tagged feature;
  every non-profile AST node is checked against `Capabilities`; `Capabilities::maxParameters()` is
  enforced.
- **REQ-023**: `StatementParser::parse()` accepts exactly one statement with optional whitespace
  and at most one trailing semicolon; extra tokens throw `ParseException::forTrailingToken()`.
  Keywords use a reserved and non-reserved table; identifiers preserve spelling and quoted flag
  and are not case-folded or length-limited; three-part qualified names use explicit parts.
- **REQ-024**: The 2.0 delivery is the single `php-db/phpdb` package on branch `2.0.x` with
  `PhpDb\` mapped to `src/`; require PHP 8.4.1+, `laminas/laminas-servicemanager`, and
  `laminas/laminas-stdlib`; suggest `laminas/laminas-hydrator` for `HydratingResultSet` and
  `laminas/laminas-eventmanager` for `EventFeature`. Driver packages require `php-db/phpdb` 2.x.
  `phpdb-parser` is R&D only and is not published.
- **REQ-025**: Live integration tests run against MySQL, MariaDB (where `phpdb-mysql` supports
  it), PostgreSQL, and SQLite covering capability profiles, rewriters, prepared binding, native
  buffering, native row prototypes, named adapters, and gateways. Local container runtime is
  wslc; CI uses Docker.
- **REQ-026**: Exception hierarchy is `PhpDb\Sql\Exception\ExceptionInterface`, `RuntimeException`,
  `InvalidArgumentException`, `ParseException` (with `SourceSpan`), and
  `UnsupportedFeatureException` (with `SqlFeature`, optional platform and span); adapter
  `InvalidQueryException` and existing exceptions retain SQLSTATE and driver error codes; driver
  errors are not wrapped as parser errors. `docs/migration.md` records the complete 2.0 removal
  list from `docs/architecture.md` section 12.9 with replacements before release.
- **REQ-027**: Sort direction uses the built-in global `\SortDirection` enum from RFC
  `enum SortDirection` (PHP 8.6, ext/standard, Implemented): unbacked cases `Ascending` and
  `Descending`. For PHP 8.4.1 through 8.5 ship a verbatim conditional polyfill at
  `src/Polyfill/SortDirection.php` loaded through composer `files` autoload. No namespaced
  duplicate exists. Deprecate the php-db polyfill when the minimum PHP version reaches 8.6 and
  remove it in the next major release.
- **REQ-028**: Schema support is implemented in phpdb-parser R&D as php-db-owned
  `PhpDb\SchemaInterface`, `PhpDb\SchemaFactory`, and the schema-aware `PhpDb\Sql\TableIdentifier`,
  then carried into `php-db/phpdb` 2.0; webware then drops its copies and consumes phpdb. php-db
  must not add `require` or `require-dev` dependencies on any webware package, and php-db tests
  must not import webware classes. `SchemaFactory` returns `PhpDb\Sql\TableIdentifierInterface`;
  `TableIdentifier` implements it. `QueryBuilder`, AST nodes, and retained gateways accept the
  schema-aware table identifier contract. The implementation preserves `getTable()`, `getSchema()`,
  `getPrefix()`, `getSeparator()`, `getUnprefixedTable()`, `getTableAndSchema()`, and the
  `SEPARATOR` default used by `SchemaFactory` and consumers. No identifier class splits dotted
  strings.
- **REQ-029**: SQL types are one vocabulary. `PhpDb\Sql\TypeInterface` at the root is the single
  contract (standalone, not extending `SqlInterface`). Core `PhpDb\Sql\Type\*` descriptors are
  the 15 SQL-92 distinct base data types from ISO/IEC 9075:1992 clause 4.1, with clause 6.1
  attributes: `Character`, `Varchar`, `Bit`, `BitVarying`, `Numeric`, `Decimal`, `Integer`,
  `SmallInteger`, `Floating`, `Real`, `DoublePrecision`, `Date`, `Time`, `Timestamp`, and
  `Interval` with `IntervalQualifier`. `CHARACTER SET` (including the NATIONAL CHARACTER and
  NATIONAL CHARACTER VARYING syntax) is an attribute of `Character` and `Varchar`; `WITH TIME
  ZONE` is an attribute of `Time` and `Timestamp`. Later-edition and vendor types (`Boolean`,
  `Json`, `BigInteger`, large objects, binary types, and vendor types) live in driver packages as
  `PhpDb\<Driver>\Sql\Type\*` implementing `TypeInterface`; SQL-92 has no BOOLEAN data type and
  uses BIT and BIT VARYING rather than BINARY and BINARY VARYING. Descriptors carry declaration
  attributes. The PHP minimum is 8.4.1 and constrained attributes use property hooks: properties
  are `public protected(set)` and validation lives directly in the `set` hook. `Type\*` and
  `Value\*` classes are non-final and not `readonly` because hooked properties cannot be readonly
  and a non-readonly class cannot extend a readonly class; external immutability comes from
  `protected(set)`. `PhpDb\Sql\Value\*` value classes extend the matching type, inherit
  `TypeInterface`, implement `PhpDb\Sql\ValueInterface`, and add `getValue()`; driver value
  subclasses may redeclare the payload property with a `set` hook that validates against inherited
  attributes. No static factories, namespace functions, or registry unless a registry becomes a
  must-have, in which case it is a backed string enum whose case values are the type class names.
  DDL columns compose a name, a `TypeInterface`, and constraints rather than one `Column\*` per type;
  grouped column behavior uses traits where needed. `Argument\Value` carries an optional
  `TypeInterface` instance, never a class-string. `ParameterType` and `ParameterTypeMap` are
  removed; drivers read the descriptor directly and normalize PHP values. `Psl\Type` is not
  adopted by this layer and `CON-004` stands.
- **REQ-030**: PHP 8.4.1 ships platform-specific `Pdo\*` subclasses extending `PDO`, including
  `Pdo\Mysql`, `Pdo\Pgsql`, and `Pdo\Sqlite`. Driver packages use the typed PDO subclass as the
  connection resource (`PhpDb\Mysql\Pdo\Connection` holds `Pdo\Mysql`, `PhpDb\Pgsql\Pdo\Connection`
  holds `Pdo\Pgsql`, `PhpDb\Sqlite\Pdo\Connection` holds `Pdo\Sqlite`). Driver factories construct
  the subclass directly or through `PDO::connect()` (which returns the driver-specific subclass;
  plain `new PDO()` returns generic `PDO`) and require the matching `ext-pdo_*` extension.
  `platform_factories` maps both `PhpDb\<Driver>\Driver` and the matching `Pdo\*` class.
  Driver-specific methods stay in the driver package or typed connection resource, never in
  `PhpDb\Sql\*` or the shared platform contract: `Pdo\Mysql` exposes `getWarningCount()`;
  `Pdo\Pgsql` exposes `copyFromArray()`, `copyFromFile()`, `copyToArray()`, `copyToFile()`,
  `escapeIdentifier()`, `getNotify()`, `getPid()`, `lobCreate()`, `lobOpen()`, `lobUnlink()`,
  and `setNoticeCallback()`; `Pdo\Sqlite` exposes `createAggregate()`, `createCollation()`,
  `createFunction()`, `loadExtension()`, `openBlob()`, and `setAuthorizer()`. PgSQL `lobCreate()`
  and `lobOpen()` and SQLite `openBlob()` are the PDO path for LOB streaming. `Pdo\Pgsql` has its
  own SQL query parser covering dollar-quoted strings, comments, and `??` escaping for the `?`
  operator; verify PDO PgSQL placeholder output (`$1` versus `?`) against it.
- **SEC-001**: No public or protected method on parser or platform classes accepts a PHP value and
  returns SQL text. `quoteValue()` and `quoteTrustedValue()` have no counterpart in the new line.
- **SEC-002**: Every runtime value is an `Argument\Value` node. The emitter writes a placeholder
  and appends the value to the `CompileContext` parameter buffer. Values reach execution only
  through `CompiledStatement::getParameterContainer()`.
- **SEC-003**: `Argument\Literal` renders only `int`, `bool`, `null`, and validated numeric
  values and produces the same `Literal\TypedLiteral` representation used by the parser.
  `Literal\TypedLiteral` holds a `TypeInterface` descriptor and decoded payload; parser
  construction is not public. String literals render by quote doubling. There is no runtime
  string literal factory; runtime strings are always `Argument\Value` parameters.
- **SEC-004**: Identifiers are objects. `Argument\Identifier` holds one unquoted name, quoted by
  the platform with quote-character doubling. Qualified names are built from explicit parts.
  Keyword positions (join type, order direction, nulls ordering, set operator) are backed enums.
- **SEC-005**: Raw SQL exists only as `Expression` and `Literal`, constructible only through
  `PhpDb\Sql\TrustedSql` or the parser. Mago guard rules forbid other construction sites.
- **SEC-006**: Parameters are collected during emission, not stored in nodes or carried through
  rewrites. The emitter asserts placeholder count equals parameter count.
- **SEC-007**: `GuardPlatform` rejects `Argument\Value` in non-parameter positions and rejects
  constructs outside `Capabilities` with `UnsupportedFeatureException` carrying feature id and
  `SourceSpan`. There is no best-effort fallback.
- **CON-001**: The root namespace is `PhpDb\Sql\`. Because 2.0 migrates the former SQL classes out
  of phpdb core into this package, the historical namespace is reclaimed intact. No 0.6.x
  compatibility layer is built and no coexistence between 0.6.x and 2.0 SQL classes is required.
- **CON-002**: Do not refactor or delete `phpdb-sql92`; it is outside the 2.x/3.x line.
- **CON-003**: The SQL:2023 Common Profile (`docs/sql-2023-baseline.md`) is the conformance
  baseline (`SqlFeature::CORE` and `SqlFeature::isBaseline()`, mandatory on every platform).
  SQL:2023 is the accepted syntax surface and feature vocabulary; constructs outside the Profile
  are capability-tagged and optional. SQL-92 is not the baseline. Removing the legacy
  `PhpDb\Adapter\Platform\Sql92` class does not change the standard baseline.
- **CON-004**: No code generation for the parser and no runtime dependency outside PHP core.
- **CON-005**: This repository is an R&D sandbox. Breaking changes, renames, and direction changes
  are allowed without BC notice, and nothing is published to Packagist from here.
- **CON-006**: All decisions in `docs/architecture.md` section 12 are settled and binding; the
  tasks and requirements in this plan reflect them. No item from that section remains open.
- **CON-007**: All CI is handled by the reusable workflow in `php-db/phpdb-qa-tools`. Consumer
  repositories keep only a thin caller workflow and define no repo-local CI jobs or Mago version
  pins. Mago is pinned and bumped in `phpdb-qa-tools` (1.70.1).
- **GUD-001**: Use `match` for discrete node and keyword dispatch instead of chained `if` blocks.
- **GUD-002**: Use named arguments for all calls to project constructors and methods, including
  single-argument calls, so call sites read as intent and review clearly. PHP built-ins may remain
  positional where names add noise. Use named constructors for exceptions
  (`forUnsupportedFeature`, `forInvalidPlacement`, and similar).
- **GUD-003**: Keep domain naming aligned with the historical PhpDb vocabulary wherever a
  historical class exists.
- **GUD-004**: Put class and interface types first in union type declarations, followed by
  builtin types; for example `LiteralInterface|int`, never the reverse.
- **PAT-001**: Strategy pattern for `PlatformInterface`, one implementation per driver package,
  selected per adapter and never by a platform name string.
- **PAT-002**: True decorator pattern for `PlatformDecoratorInterface` implementations; a decorator
  wraps a platform and delegates, it never extends a statement node.
- **PAT-003**: Parser technique is hand-written lexer, recursive descent for statements, and Pratt
  expression parsing.
- **PAT-004**: ResultSet iteration uses PHP generators behind `IteratorAggregate` and stores no
  rows; buffering is delegated to `ResultInterface` and the native driver extension.
- **PAT-005**: Type and value constraints use PHP 8.4 property hooks. Validation lives directly
  in the `set` hook; there is no `validateLength()` or any other validation helper method.
  Properties use `public protected(set)` so external code cannot write them while driver
  subclasses can redeclare the hooked property. An overridden hook replaces the parent hook, so
  a driver subclass carries the complete range validation inline. `Type\*` and `Value\*` classes
  are non-final and not `readonly`; classes with no downstream validation may be marked `final`
  later. This exact shape must not drift:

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

  The same pattern applies to value payloads. The core value keeps a plain `public protected(set)`
  payload property, and a driver value subclass redeclares it with a hook that validates against
  inherited type attributes:

  ```php
  class Varchar extends \PhpDb\Sql\Type\Varchar implements ValueInterface
  {
      public protected(set) string $value;

      public function __construct(string $value, int $length, ?string $characterSet = null)
      {
          parent::__construct($length, $characterSet);
          $this->value = $value;
      }
  }

  // PhpDb\Mysql\Sql\Value\Varchar
  final class Varchar extends \PhpDb\Sql\Value\Varchar
  {
      public protected(set) string $value {
          set(string $value) {
              if (strlen($value) > $this->length) {
                  throw new InvalidArgumentException('value exceeds the column length');
              }

              $this->value = $value;
          }
      }
  }
  ```

## 2. Implementation Steps

### Implementation Phase 1

- GOAL-001: Establish the package skeleton, tooling, exception contract, and foundational value
  types that every later phase uses.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-001 | Create `composer.json`: name `php-db/phpdb-parser`, description "SQL:2023 parser and platform compilation layer for php-db", license BSD-3-Clause, PHP `~8.4.1 \|\| ~8.5.0 \|\| ~8.6.0` with Composer platform override `8.4.99`, PSR-4 `PhpDb\\Sql\\` -> `src/`, `autoload.files` including `src/Polyfill/SortDirection.php`, autoload-dev `PhpDbTest\\Sql\\` -> `test/unit/`, and scripts `check`, `cs-check`, `cs-fix`, `static-analysis`, `test`, `test-coverage`, `mutation-test`. Install the dev dependencies with `composer require --dev phpunit/phpunit infection/infection php-db/phpdb-qa-tools:0.1.x-dev`, so `php-db/phpdb-qa-tools` appears in `require-dev` as a development-only dependency matching sibling php-db packages. | ✅ | 2026-12-27 |
| TASK-002 | Create tooling files: `mago.toml` extending `vendor/php-db/phpdb-qa-tools/mago.toml` with `php-version = "8.4.1"` and source paths `src`, `test`; `phpunit.xml.dist` based on `vendor/php-db/phpdb-qa-tools/templates/phpunit.xml.dist` with unit test suites over `./test/unit` and `./test/security`, strict output/deprecation flags, and `cacheDirectory=".phpunit.cache"`; `infection.json5.dist` targeting `src` with Mago as `staticAnalysisTool`; `.gitattributes` export-ignore entries; and `.github/workflows/continuous-integration.yml` as a thin caller workflow with one `qa` job invoking `php-db/phpdb-qa-tools/.github/workflows/continuous-integration.yml@0.1.x` with `secrets: inherit`, `php-versions: '["8.4", "8.5"]'`, `coverage-php-version: "8.5"`, `enable-codecov: true`, and `enable-infection: true`. Do not define repo-local CI jobs, standalone Mago invocations, or Mago version pins; the Mago version and all CI behavior are owned by `phpdb-qa-tools` (CON-007). | ✅ | 2026-12-27 |
| TASK-003 | Create `src/Exception/ExceptionInterface.php`, `src/Exception/RuntimeException.php`, `src/Exception/InvalidArgumentException.php`, and `src/Exception/UnsupportedFeatureException.php`. Implement named constructors `forUnsupportedFeature(SqlFeature $feature, ?SourceSpan $span, ?string $platformName = null)`, `forInvalidPlacement(string $position, string $nodeClass, ?SourceSpan $span = null)`, and `forPlaceholderCountMismatch(int $emitted, int $collected)`. | ✅ | 2026-12-26 |
| TASK-004 | Create `src/SourceSpan.php` with readonly `startLine`, `startColumn`, `endLine`, `endColumn`, and `src/Platform/ServerVersion.php` parsing `major.minor.patch` with named constructor `fromString(string $version)`. Create `src/Polyfill/SortDirection.php` with the verbatim global conditional polyfill (`if (! enum_exists('SortDirection')) { enum SortDirection { case Ascending; case Descending; } }`) for PHP below 8.6, loaded by composer `files`, and note the deprecation trigger when the minimum PHP version reaches 8.6. Add unit tests in `test/unit/SourceSpanTest.php`, `test/unit/Platform/ServerVersionTest.php`, and `test/unit/Polyfill/SortDirectionTest.php` asserting both cases exist and no namespaced duplicate exists. | ✅ | 2026-12-26 |
| TASK-005 | Create `src/Platform/SqlFeature.php` as a string-backed enum with `CORE` for SQL-92 mandatory constructs, cases for SQL:2023 ids `F292`, `F868`, `T054`, `T055`, `T056`, `T081`, `T133`, `T626`, `T662`, `T801`, `T802`, `T803`, `T811` to `T814`, `T860` to `T864`, `T879` to `T882`, plus `MERGE` and `PROPERTY_GRAPH`, and baseline feature cases for CTEs, recursive CTEs, windows, `FILTER`, grouping sets, `IS DISTINCT FROM`, `LATERAL`, `FETCH ... WITH TIES`, and every other optional AST construct in section 8. Create `src/Platform/Capabilities.php` with readonly `supports(SqlFeature $feature): bool` and `maxParameters(): int` over an explicit feature list and limit. | ✅ | 2026-12-26 |
| TASK-006 | Create `src/ParameterContainer.php` as a readonly positional collection of `Argument\Value` nodes in final placeholder order implementing `Countable` and `IteratorAggregate` with `toArray(): array`, and `src/CompiledStatement.php` with `getSql(): string` and `getParameterContainer(): ParameterContainer`. Create `src/Platform/CompileContext.php` with `addParameter(Argument\Value $value): void`, named and positional placeholder slots, `nextPlaceholder(): string` delegated to the platform, `parameterContainer(): ParameterContainer`, and placeholder-count and `maxParameters()` assertions. | ✅ | 2026-12-26 |

### Implementation Phase 2

- GOAL-002: Implement the identity, parameter, literal, and raw-SQL node model that carries the
  injection invariant.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-007 | Create `src/Argument/Identifier.php` holding one unquoted name with `getName(): string`, `src/Argument/QualifiedIdentifier.php` constructed only from an explicit list of `Identifier` parts with `getParts(): array`, and `src/TableIdentifier.php` supporting schema, table, prefix, and separator through explicit constructors, with the accessors required by `SchemaFactory` (`getTable()`, `getSchema()`, `getPrefix()`, `getSeparator()`, `getUnprefixedTable()`, `getTableAndSchema()`, `SEPARATOR`). Type-hint the schema-aware `TableIdentifierInterface` at AST, `QueryBuilder`, and gateway boundaries; `TableIdentifier` is the schema-aware implementation produced by `SchemaFactory`. Parsing dotted strings is not provided on any identifier class. | ✅ | 2026-12-26 |
| TASK-008 | Create `src/Argument/Value.php` as the parameter node holding `mixed $value` and an optional `TypeInterface` descriptor instance, never a `class-string`. The `ParameterType` enum and `ParameterTypeMap` are removed; SQL types come from `TypeInterface` and `Type\*` (TASK-050). Add unit tests confirming arbitrary strings, objects, and SQL fragments remain encapsulated and expose no SQL string, that a `TypeInterface` descriptor instance is retained, and that the descriptor is preserved through compilation. | ✅ | 2026-12-26 |
| TASK-009 | Create `src/Argument/Literal.php` with closed named constructors `fromInt(int $value)`, `fromBool(bool $value)`, `fromNull()`, and `fromValidatedNumeric(string $digits)` accepting only `/^[+-]?[0-9]+(\.[0-9]+)?$/`; no string factory exists. Create `src/Literal/TypedLiteral.php` wrapping a `(TypeInterface&ValueInterface)` value representation that supplies both descriptor and payload, with non-public constructor and parser-only factory; `Argument\Literal` produces this same typed literal representation. String literals render by doubling the single quote. Add `test/unit/Argument/LiteralTest.php` and `test/unit/Literal/LiteralTest.php` covering closed factories, rejection of string input to `Argument\Literal`, invalid numeric text, descriptor and payload validation, quote doubling, and non-public constructors. | | |
| TASK-010 | Create `src/Expression.php` and `src/Literal.php` as the raw-SQL nodes with private constructors and static factories restricted to `src/TrustedSql.php` (`TrustedSql::expression(string $sql): Expression`, `TrustedSql::literal(string $sql): Literal`). Mark construction factories `@internal`. The Mago guard rules that forbid construction outside the allowlist are tracked by TASK-035. | ✅ | 2026-12-26 |
| TASK-011 | Add `test/unit/Argument/IdentifierTest.php` proving quote characters, dots, and whitespace remain part of one identifier name and are not split or interpreted before platform quoting. Add `src/Argument/Placeholder.php` with named constructors `positional(int $ordinal)` and `named(string $name)` plus accessors and placeholder style validation; add `test/unit/Argument/PlaceholderTest.php`. | ✅ | 2026-12-26 |
| TASK-050 | Create `src/TypeInterface.php` at the root as the standalone SQL type contract, `src/ValueInterface.php` at the root as the typed payload contract, and the SQL-92-only `src/Type/*.php` descriptors for the 15 clause 4.1 base types: `Character`, `Varchar`, `Bit`, `BitVarying`, `Numeric`, `Decimal`, `Integer`, `SmallInteger`, `Floating`, `Real`, `DoublePrecision`, `Date`, `Time`, `Timestamp`, and `Interval` with `IntervalQualifier`. `CHARACTER SET` (including NATIONAL CHARACTER and NATIONAL CHARACTER VARYING syntax) is an attribute of `Character` and `Varchar`; `WITH TIME ZONE` is an attribute of `Time` and `Timestamp`; no separate national or time zone type classes exist. Remove the non-SQL-92 descriptors (`Boolean`, large objects, binary types, `BigInteger`, `Json`); driver packages carry those. Constrained attributes are `public protected(set)` properties with validation directly in the `set` hook (PAT-005); there is no validation helper method. `Type\*` and `Value\*` classes are non-final and not `readonly`; matching `src/Value/*.php` classes extend the types and implement `ValueInterface`, inheriting `TypeInterface` and adding `getValue()`. Add `test/unit/Type/TypeVocabularyTest.php` and `test/unit/Type/IntervalQualifierTest.php` asserting the SQL-92 base vocabulary, inheritance, value interfaces, hook validation, and invalid attributes. Add `test/unit/Value/ValueTypesTest.php` and `test/unit/Value/ValueHookTest.php` covering every core `Value\*` class, `protected(set)` immutability, and subclass hook validation. No static factories, namespace functions, or registry unless a registry becomes a must-have; then it is a backed string enum with class-string case values. | ✅ | 2026-12-27 |
| TASK-051 | Raise the PHP minimum to 8.4.1 across `composer.json` and the lock file, `mago.toml`, CI matrix, README, architecture, and plan. Convert `Type\*` and `Value\*` constraint properties to `public protected(set)` property hooks with validation directly in the `set` hook (PAT-005), remove `readonly` and `final` from the extensible Type and Value classes, and add tests proving external `protected(set)` immutability and driver-style subclass hook overrides. | ✅ | 2026-12-27 |

### Implementation Phase 3

- GOAL-003: Implement immutable AST statement nodes and the fluent construction API under the
  historical names.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-012 | Create `src/SqlInterface.php` as the marker implemented by every statement and expression node, `src/Wildcard.php`, `src/Select.php`, `src/Combine.php`, and backed keyword enums `JoinType`, `Quantifier`, and `SetOperator`. `Select` exposes immutable `columns()`, `from()` for one identifier or table identifier, `join($table, ?ExpressionInterface $on, JoinType $type = JoinType::Inner)` with required ON conditions except for CROSS JOIN, `where()`, `group()`, `having()`, `order()` with the global `\SortDirection` enum, `limit()`, `offset()`, `quantifier()`, and `combine(SelectInterface $select, SetOperator $operator, ?Quantifier $quantifier = null): Combine`. Strings in identifying positions are one identifier; expression positions accept AST nodes only; aliases use array keys; `limit()` and `offset()` lower to standard `FetchFirst` and `Offset` nodes. `Combine` supports nested set expressions and platform rendering preserves grouping with parentheses. | ✅ | 2026-12-27 |
| TASK-013 | Create predicate nodes in `src/Predicate/`: `PredicateInterface`, `Operator`, `In`, `NotIn`, `Between`, `NotBetween`, `Like`, `NotLike`, `IsNull`, `IsNotNull`, `Exists`, and a boolean set node `PredicateSet` with `AND` and `OR` combinations. Value operands are wrapped in `Argument\Value` or `Argument\Literal` nodes; `In` expands an array into one `Argument\Value` per element; constructors reject raw string SQL fragments. | ✅ | 2026-12-27 |
| TASK-014 | Create DML nodes `src/Insert.php`, `src/Update.php`, and `src/Delete.php` using fluent immutable methods with historical names `values(array $values)`, `columns(array $columns)`, `set(array $set)`, `where(...)`, plus `DEFAULT` value support and row-value assignments. `returning` is excluded because it is not in the SQL:2023 version 1 scope. | | |
| TASK-015 | Create DDL nodes `src/Ddl/CreateTable.php`, `src/Ddl/AlterTable.php`, `src/Ddl/DropTable.php`, `src/Ddl/Column/Column.php`, `src/Ddl/Constraint/PrimaryKey.php`, `src/Ddl/Constraint/UniqueKey.php`, `src/Ddl/Constraint/ForeignKey.php`, `src/Ddl/Constraint/Check.php`, and `src/Ddl/Index/Index.php`. A column declaration composes a `PhpDb\Sql\TypeInterface` descriptor (TASK-050) with name, nullability, default, and constraints instead of defining one column class per SQL type name; grouped column behavior uses traits where needed, and the driver platform renders the type spelling from the descriptor. | | |
| TASK-016 | Add `test/unit/SelectTest.php`, `test/unit/InsertTest.php`, `test/unit/UpdateTest.php`, `test/unit/DeleteTest.php`, and `test/unit/Ddl/CreateTableTest.php` proving immutability, that predicate values become `Argument\Value`, that identifying strings are single identifiers, that SQL fragments are rejected in expression positions, that `limit()`/`offset()` emit standard nodes, and that no string value is ever stored as a raw node. | | |

### Implementation Phase 4

- GOAL-004: Implement the standard SQL lexer, expression parser, and statement parser for the
  section 8 scope (SQL:2023 Common Profile baseline plus tagged non-profile constructs), with
  source spans and defensive limits.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-017 | Create `src/Lexer.php`, `src/Token.php`, `src/TokenType.php`, and a reserved and non-reserved keyword table. Tokens carry `SourceSpan`. Lex identifiers, quoted and Unicode delimited identifiers, string literals including national and Unicode forms, numeric literals with underscore separators, hex and binary literals, date/time/timestamp/interval literals, operators, punctuation, SQL comments, `?` positional parameter markers, and `:name` named parameter markers. Enforce configurable maximum input length and token count. | | |
| TASK-018 | Create `src/ExpressionParser.php` using Pratt parsing with explicit binding powers for `OR`, `AND`, `NOT`, comparisons, `IS [NOT] NULL`, `IS [NOT] TRUE/FALSE/UNKNOWN`, `IS [NOT] DISTINCT FROM`, `[NOT] IN`, `[NOT] BETWEEN`, `[NOT] LIKE ... ESCAPE`, arithmetic, concatenation, `CASE`, `CAST` with the standard type forms, function calls including `EXTRACT`, `POSITION`, `SUBSTRING ... FROM ... FOR`, `OVERLAY`, `TRIM`, `GROUPING()`, `COALESCE`, `NULLIF`, `GREATEST`, `LEAST`, `COLLATE`, `AT TIME ZONE`, aggregate `DISTINCT` and `FILTER`, subqueries, and parenthesised expressions. Parameter markers produce `Argument\Placeholder`; literal tokens produce `PhpDb\Sql\Literal\TypedLiteral` nodes carrying a `TypeInterface` descriptor; extra type names resolve through the driver type hook; mixed positional and named markers throw `ParseException`. | | |
| TASK-019 | Create `src/StatementParser.php` with `parse(string $sql): SqlInterface` accepting exactly one statement, optional whitespace, and at most one trailing semicolon. Implement `SELECT`: `WITH [RECURSIVE]` with `SEARCH`/`CYCLE`, `DISTINCT`, select list and aliases, `FROM` with derived tables and `LATERAL`, joins, `WHERE`, `GROUP BY` with `GROUPING SETS`/`CUBE`/`ROLLUP`, `HAVING`, window functions with `OVER`, named `WINDOW` clauses and `ROWS`/`RANGE`/`GROUPS` frames, `ORDER BY` with `NULLS FIRST` and `NULLS LAST`, `OFFSET ... ROW\|ROWS`, `FETCH FIRST\|NEXT ... ROWS ONLY\|WITH TIES`, `UNION`, `INTERSECT`, `EXCEPT` with `ALL` and `DISTINCT`, and `VALUES` derived tables. | | |
| TASK-020 | Extend `StatementParser` with `INSERT` (multi-row values, `DEFAULT` values, `INSERT ... SELECT`, `INSERT ... DEFAULT VALUES`), `UPDATE` with row-value assignments, `DELETE`, and `WITH` on `INSERT`/`UPDATE`/`DELETE`, including subqueries and parameter markers. | | |
| TASK-021 | Extend `StatementParser` with `CREATE TABLE`, `ALTER TABLE`, and `DROP TABLE`, the column types from TASK-015, and table constraints. | | |
| TASK-022 | Create `src/Exception/ParseException.php` extending `RuntimeException` with `getSourceSpan(): SourceSpan` and named constructors `forUnexpectedToken(Token $token, array $expected)`, `forTrailingToken(Token $token)`, `forMixedPlaceholderStyles()`, `forUnsupportedFeature(SqlFeature $feature, SourceSpan $span)`, and `forLimitExceeded(string $limitName, int $limit)`. | | |
| TASK-023 | Add parser test suites under `test/unit/Parser/` for every expression, SELECT, DML, and DDL construct in section 8, keyword classification, quoted and Unicode identifiers, case preservation, three-part names, spans on errors, trailing-token rejection, mixed-placeholder rejection, and resource limits. Add `test/unit/Parser/RoundTripTest.php` asserting parse-render-parse structural equality for the corpus, and `test/unit/Parser/LexerFuzzTest.php` with a deterministic corpus of malformed input asserting only `ParseException` or a valid AST, never a PHP error or hang. | | |

### Implementation Phase 5

- GOAL-005: Implement the standard SQL platform (SQL:2023 Common Profile baseline with optional
  tagged non-profile constructs), the compilation pipeline, and the strategy and decorator
  contracts.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-024 | Create `src/Platform/PlatformInterface.php` with `getCapabilities(): Capabilities` and `compile(SqlInterface $sqlObject): CompiledStatement` only; no `getName()`. Create `src/Platform/PlatformDecoratorInterface.php` extending `PlatformInterface` with `setDecoratedPlatform(PlatformInterface $platform): void`. Add `src/Platform/PlatformFactoryInterface.php` for driver platform factories. | | |
| TASK-025 | Create `src/Platform/AbstractPlatform.php`. Its `compile()` creates `CompileContext`, resolves positional and named `Argument\Placeholder` slots, dispatches by node class with `match` to one protected `process*` method per node type, renders AST structure with the SQL:2023 Common Profile as the mandatory baseline and non-profile tagged constructs in standard form, collects parameters through `CompileContext::addParameter()`, checks placeholder count and `maxParameters()`, and returns `CompiledStatement`. It imports no concrete `Type\*` class and performs no type-name or typed-literal rendering; those are protected hooks implemented by the concrete and driver platforms. Provide `quoteIdentifier(Argument\Identifier): string` and `quoteIdentifierChain(Argument\QualifiedIdentifier): string`; expose no value-quoting or name method. | | |
| TASK-026 | Create concrete `src/Platform/Platform.php` extending `AbstractPlatform` as the extensible standard platform. It implements the SQL-92 reference base type renderings and typed-literal renderings behind the `AbstractPlatform` hooks, has no `getName()`, and is not `final` so driver platforms can extend it, override vendor spellings, and render their own `Type\*` classes. Create `src/Platform/RewritePlatform.php` and `src/Platform/AstRewriterInterface.php` for ordered AST-to-AST rewrites that delegate to the inner platform. `limit()`/`offset()` lowering produces standard `FetchFirst`/`Offset` nodes. | | |
| TASK-027 | Create `src/Platform/GuardPlatform.php`. Before delegating, walk the AST and throw `UnsupportedFeatureException` for optional nodes whose `SqlFeature` is not in `getCapabilities()`; accept `CORE` nodes unconditionally; throw `InvalidArgumentException::forInvalidPlacement()` for `Argument\Value` in identifier or keyword positions and for bound values in non-bindable limits. | | |
| TASK-028 | Add `test/unit/Platform/AbstractPlatformTest.php`, `test/unit/Platform/PlatformDecoratorTest.php`, and `test/unit/Platform/GuardPlatformTest.php` covering dispatch, positional and named placeholder binding, missing/extra binding errors, placeholder count and `maxParameters()`, quote-doubled string literals, typed literal and type-name rendering hooks, decorator delegation, `CORE` versus optional capability rejection, and invalid placement rejection. | | |

### Implementation Phase 6

- GOAL-006: Provide the first three driver platforms and their capability profiles in the driver
  packages.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-029 | In `phpdb-mysql`, which owns `PhpDb\Mysql\*`, create `PhpDb\Mysql\Sql\Platform` extending `PhpDb\Sql\Platform\Platform` with backtick identifier quoting, `?` placeholders, `CONCAT(...)` concatenation, typed literal syntax, MySQL type spellings, and MySQL function names. Add MySQL `PhpDb\Mysql\Sql\Type\*` and matching `Value\*` classes for later-edition and vendor types, rendered by this platform. Create `PhpDb\Mysql\Pdo\Connection` holding the typed `Pdo\Mysql` resource (REQ-030), and a MySQL factory that constructs `Pdo\Mysql` directly or via `PDO::connect()`. Create `PhpDb\Mysql\Sql\Capabilities` with `forVersion()` and `forConnection(DriverInterface $driver, ServerVersion $version)`, handling MySQL and MariaDB flavor from the version string, `maxParameters()` 65535, `PhpDb\Mysql\Sql\Rewriter\FetchFirstToLimit`, `PhpDb\Mysql\Sql\Rewriter\OffsetWithoutLimit`, and `PhpDb\Mysql\Container\SqlPlatformFactory`; register `platform_factories` mappings for `PhpDb\Mysql\Driver` and `Pdo\Mysql` in `PhpDb\Mysql\ConfigProvider` under `AdapterInterface::class` (no `PlatformInterface::class` alias). Do not add `ParameterTypeMap`; binding consumes each `Argument\Value` and its `TypeInterface` descriptor directly. | | |
| TASK-030 | In `phpdb-pgsql`, which owns `PhpDb\Pgsql\*`, create `PhpDb\Pgsql\Sql\Platform` extending the core `Platform` with double-quote identifier quoting, `$1` placeholder output, typed literal syntax, PostgreSQL type spellings, and PostgreSQL function names; add PostgreSQL `Type\*` and `Value\*` classes rendered by this platform. Create `PhpDb\Pgsql\Pdo\Connection` holding the typed `Pdo\Pgsql` resource (REQ-030), expose PgSQL driver-specific PDO methods only through the driver package, and verify `$1` versus `?` placeholder behavior against the `Pdo\Pgsql` query parser. Create `PhpDb\Pgsql\Sql\Capabilities` with `forVersion()` and `forConnection()` reflecting `NULLS NOT DISTINCT` from 15, `ANY_VALUE` and underscore literals from 16, and `maxParameters()` 65535; and `PhpDb\Pgsql\Container\SqlPlatformFactory` registered in `PhpDb\Pgsql\ConfigProvider` `platform_factories` for per-adapter resolution including `Pdo\Pgsql`. | | |
| TASK-031 | In `phpdb-sqlite`, which owns `PhpDb\Sqlite\*`, create `PhpDb\Sqlite\Sql\Platform` extending the core `Platform` with double-quote identifier quoting, `?` placeholders, typed literal syntax, SQLite type affinity mapping, and SQLite function names; add SQLite `Type\*` and `Value\*` classes rendered by this platform. Create `PhpDb\Sqlite\Pdo\Connection` holding the typed `Pdo\Sqlite` resource (REQ-030), with SQLite driver-specific PDO methods exposed only through the driver package. Create `PhpDb\Sqlite\Sql\Capabilities` with `forVersion()` and `forConnection()` reflecting `docs/platforms/sqlite.md`, compile options, and `SQLITE_MAX_VARIABLE_NUMBER` / `maxParameters()`; and `PhpDb\Sqlite\Container\SqlPlatformFactory` registered in `PhpDb\Sqlite\ConfigProvider` `platform_factories` for per-adapter resolution including `Pdo\Sqlite`. | | |
| TASK-032 | Add per-driver unit tests in each driver package under `test/unit/Sql/PlatformTest.php`, `test/unit/Sql/CapabilitiesTest.php`, `test/unit/Sql/RewriterTest.php`, and `test/unit/Container/SqlPlatformFactoryTest.php` asserting the factory builds a platform for a driver instance, `ServerVersion`, connection capabilities, explicit `server_version` and `capabilities` overrides, MariaDB flavor handling, rendering of driver `Type\*` and `Value\*` classes, and typed `Pdo\*` connection resources. Add a shared data provider in phpdb-parser `test/unit/Platform/CapabilityMatrixTest.php` asserting the Feature x Platform expectations from `docs/sql-2023-baseline.md` and `docs/platforms/`, including MariaDB where applicable. | | |
| TASK-052 | Across the three driver packages, implement REQ-030: typed `Pdo\Mysql`, `Pdo\Pgsql`, and `Pdo\Sqlite` connection resources and factories, `platform_factories` mappings for both phpdb driver and `Pdo\*` classes, extension availability checks, and tests for direct construction and `PDO::connect()` construction. Expose driver-specific PDO methods only through driver package APIs and verify PDO PgSQL placeholder handling against `Pdo\Pgsql`. | | |
| TASK-053 | Implement REQ-028 schema support in phpdb-parser R&D now: `src/SchemaInterface.php` and `src/SchemaFactory.php` under `PhpDb\`, the schema-aware `src/TableIdentifier.php` and `TableIdentifierInterface.php`, `PhpDb\` PSR-4 autoload mapping, and tests for call-time, per-table, configured, enum, and backup precedence plus config/enum validation and `Select` compilation. `SchemaFactory` uses only PHP core and `PhpDb\Sql\Exception\InvalidArgumentException`; no Psl or webware dependency is added. | ✅ | 2026-12-27 |
| TASK-054 | Align the SQL feature taxonomy and `Capabilities` with the formal SQL:2023 Common Profile in `docs/sql-2023-baseline.md`: redefine `SqlFeature::CORE` as the aggregate marker for the 98 common Core client-language features, add the 22 optional-profile feature cases plus `isBaseline()`, add cases for the 20 non-common Core features and missing non-profile optional features, and make `Capabilities::supports()` always accept baseline cases while gating all other cases. Update `CapabilitiesTest` and the baseline wording in `docs/architecture.md`, `docs/sql-2023-baseline.md`, and this plan. This supersedes the SQL-92 `CORE` mapping built in TASK-005. `GuardPlatform` and per-driver capability coverage remain in TASK-027 and TASK-029 through TASK-032. | ✅ | 2026-12-27 |

### Implementation Phase 7

- GOAL-007: Prove the security invariant across the full surface and record the R&D viability
  verdict.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-033 | Create `test/security/InjectionPayloadCorpusTest.php` and `test/security/InjectionPayloadCorpus.php`. Payloads include single and double quotes, backslash, null byte, line comment, block comment, semicolon, UNION SELECT fragment, and closing parentheses. For every builder value position and every platform, assert the emitted SQL string is byte-identical regardless of payload and the payload appears only in `CompiledStatement::getParameterContainer()`. | | |
| TASK-034 | Create `test/security/IdentifierQuotingTest.php` feeding adversarial identifier names to each platform and asserting quote-character doubling and no structural change. Create `test/security/PlaceholderInvariantTest.php` asserting every emitted placeholder has exactly one parameter and no compiled statement exposes a value-rendering API. | | |
| TASK-035 | Add Mago guard rules: forbid `Expression`, `Literal`, and `TrustedSql` construction outside the allowlisted files; forbid `string` interpolation or concatenation in constructors of SQL-bearing nodes and in `AbstractPlatform` protected `process*` methods. Verify `mago guard` fails on a fixture that violates each rule. | | |
| TASK-036 | Run full verification: `composer check` on PHP 8.4.1, 8.5, and 8.6; PHPUnit unit and security suites; Infection mutation run on `src/`; confirm no `quoteValue` or `quoteTrustedValue` exists in `src/`. | | |
| TASK-037 | Finalize `README.md` and `docs/architecture.md` with parser, platform compilation, driver integration, and 0.6.x to 2.0 migration examples. Record the viability verdict in `docs/viability.md`, one pass or fail row per `REQ-`, `SEC-`, `CON-`, and `PAT-` identifier in this plan. Do not publish or tag from this R&D repository. | | |

### Implementation Phase 8

- GOAL-008: On a proven viability verdict and after `php-db/phpdb` 1.0 has been cut, migrate the
  design into `php-db/phpdb` branch `2.0.x` with history preserved and apply the required
  integration changes there.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-038 | Review `docs/viability.md` with the owner. Proceed only when every requirement row passes, the owner approves migration, and `php-db/phpdb` 1.0 has been cut. Record the approval date and the 1.0 release tag or commit in `docs/viability.md`. | | |
| TASK-039 | Verify or recreate branch `2.0.x` in `php-db/phpdb` from the chosen post-1.0 base. A placeholder `2.0.x` branch may already exist at the same commit as `0.6.x`; do not migrate into it before 1.0 is cut. Record the base commit hash in `docs/viability.md`. | | |
| TASK-040 | Import the `phpdb-parser` history into the `phpdb` `2.0.x` branch with a history-preserving method: a `git subtree` merge of the R&D repository or an equivalent merge commit that retains the R&D commit ancestry. Record the exact procedure and resulting merge commit hash in `docs/viability.md`. | | |
| TASK-041 | In `phpdb` branch `2.0.x`, deliver the single `php-db/phpdb` package with `PhpDb\` mapped to `src/` and update `composer.json` autoload, scripts, and dependencies per REQ-024. Move parser source to final paths, remove old `PhpDb\Sql\*` classes, old decorators, and the old `PhpDb\Adapter\Platform\PlatformInterface`, `AbstractPlatform`, and `Sql92` classes, implement `PhpDb\Sql\QueryBuilder`, the execution bridge (`prepareStatement`, `executeStatement`, `createStatement(?CompiledStatement)`, `StatementInterface::setParameterContainer`, `prepare()`, `execute()`), remove raw string adapter and connection methods, `getHelpers()`, `PhpDb\Adapter\ParameterContainer`, `quoteValue`, `quoteTrustedValue`, and platform `getName()`, and update adapters, core execution, and driver packages to consume `CompiledStatement` and `TypeInterface` descriptors directly. | | |
| TASK-042 | In `phpdb` branch `2.0.x`, implement `PhpDb\Adapter\Platform\PlatformResolver` reading the `platform_factories` registry contributed by driver `ConfigProvider` entries under `AdapterInterface::class`; the resolver maps driver class to `PhpDb\<Driver>\Container\SqlPlatformFactory` and passes driver, resolved `ServerVersion`, and capabilities. Retain and adapt named adapter support: `PhpDb\Container\AbstractAdapterInterfaceFactory` registered under `abstract_factories` in `PhpDb\ConfigProvider`, config entries under `PhpDb\ConfigProvider::NAMED_ADAPTER_KEY` (`adapters`), and the default `AdapterInterfaceFactory`; both use the resolver and no global `PlatformInterface::class` alias exists. Add tests for `ReadAdapter` and `WriteAdapter`, separate adapters and platform instances, per-adapter capabilities, `server_version` and `capabilities` overrides, resolution by service name, and absence of `PlatformInterface::getName()`. | | |
| TASK-043 | In `phpdb` branch `2.0.x`, refactor `PhpDb\ResultSet\*` to generators and remove userland buffering: make `ResultSetInterface` extend `IteratorAggregate` and `Countable`; implement `AbstractResultSet::getIterator(): Traversable` as a fresh generator that maps each source row through `mapRow()`; remove `buffer()`, `isBuffered()`, `RowBufferState`, `$bufferedRows`, `HOLDS_MAPPED_ROWS`, the derived buffering booleans, and the manual `rewind`, `valid`, `next`, `key`, `current` methods and position fields. Preserve `initialize()`, clone, `getFieldCount()`, `toArray()`, `getDataSource()`, `count()` delegation, and row shapes for `ResultSet`, `ArrayResultSet`, `ObjectResultSet`, `HydratingResultSet`, and `RowPrototypeResultSet`. `HydratingResultSet` rehydrates per pass; the old same-object identity across passes is dropped. | | |
| TASK-044 | In `phpdb` branch `2.0.x`, retain `PhpDb\TableGateway\*`, `PhpDb\RowGateway\*`, `PhpDb\Feature\FeatureInterface`, `PhpDb\Metadata\*`, driver `Metadata\Source`, and the Profiler (`PhpDb\Adapter\Profiler\*`) with historical namespaces. Adapt `AbstractTableGateway`, `TableGateway`, `AbstractRowGateway`, and `RowGateway` to use `QueryBuilder` or `AdapterInterface`, build migrated `PhpDb\Sql\*` AST nodes, compile through `PlatformInterface::compile()` to `CompiledStatement`, and execute through `prepareStatement`/`executeStatement`. Adapt `TableGateway\Feature\*` and `RowGateway\Feature\*` (`FeatureSet`, `AbstractFeature`, `EventFeature`, `GlobalAdapterFeature`, `MetadataFeature`, `PrimaryReplicaFeature`, `MasterSlaveFeature`, `RowGatewayFeature`, `SequenceFeature`) to the new contracts. Replace `SequenceFeature` platform-name branching and raw SQL with `SqlFeature` capabilities and AST-built statements. Adapt metadata sources to AST-built queries with `TrustedSql` fixed fragments inside drivers and `Argument\Identifier`/`Argument\Value` for runtime names and values. Adapt `ProfileShape` to carry compiled SQL and `ParameterContainer` on the execution path. Map read/write split features to named adapters where applicable. Type-hint the schema-aware table identifier contract (REQ-028), keep identifiers produced by the phpdb-owned `SchemaInterface`/`SchemaFactory` working through `QueryBuilder`, `Select`, `TableGateway`, `RowGateway`, and DDL, and record the carried-over `SchemaInterface`/`SchemaFactory`/`TableIdentifier` ownership in `docs/migration.md`. | | |
| TASK-045 | Add and port regression tests for retained components in `phpdb` branch `2.0.x`: `test/unit/ResultSet/` and `test/integration/ResultSet/` for single pass over one-shot sources, repeated passes over arrays and natively buffered driver results, second-pass failure over unbuffered sources, row shapes, count, field count, empty source, and absence of a ResultSet buffer API; `test/unit/TableGateway/`, `test/unit/RowGateway/`, and integration tests for select/insert/update/delete, `RowGateway::save()`/`delete()`, `FeatureSet` hooks, `RowGatewayFeature` with `RowPrototypeResultSet`, `EventFeature`, `MetadataFeature`, `PrimaryReplicaFeature`, and `SequenceFeature`; named adapter tests with gateways in a read/write configuration. Add metadata source tests for each driver (AST compilation, identifier quoting, parameter binding, `MetadataFeature`, primary key discovery), profiler tests for `ProfileShape` SQL and parameters plus the traccio consumer contract, execution bridge tests, placeholder/literal tests, builder string tests, and capability/version detection tests required by REQ-017 through REQ-026, plus the schema-aware identifier tests in TEST-026. | | |
| TASK-046 | In `phpdb` branch `2.0.x` and the driver packages, make `PhpDb\Adapter\Driver\ResultInterface` the single buffering owner: keep `buffer(): void` and `isBuffered(): bool` as the contract. mysqli uses native `store_result()` and `data_seek(0)` and throws when buffering is requested after iteration started; pgsql reports `isBuffered()` true and resets the fetch position on rewind; PDO uses a native mechanism where its driver provides one or throws a named unsupported-buffering exception instead of a silent no-op. Keep the `buffer_results` option flowing through driver and statement construction. Add driver Result buffering tests. | | |
| TASK-047 | Implement native row prototype materialization in `phpdb` branch `2.0.x` and the driver packages per REQ-016: add `PhpDb\ResultSet\RowPrototypeConfig` carrying class name, constructor arguments, and the props-late choice per result; add `PhpDb\Adapter\Driver\RowPrototypeAwareInterface` with `useRowPrototype(RowPrototypeConfig): bool`; have `AbstractResultSet::initialize()` call it when the data source supports it and yield driver-returned objects directly when true, otherwise `mapRow()`. Pass configs only from per-result set or factory options, never global driver state. Evaluate PDO `FETCH_CLASS` with `constructorArgs` and optional `PDO::FETCH_PROPS_LATE` (default: properties before constructor; `FETCH_PROPS_LATE`: constructor before properties; no flag skips the constructor for `FETCH_CLASS`), mysqli `mysqli_result::fetch_object($class, $constructorArgs)` (always properties before constructor; no props-late flag), and pgsql `pg_fetch_object()` including its constructor order. Define compatibility rules by prototype shape, not by whether `populate()` exists. Because `populate()` is usually a proxy (for example `RowGateway::__set()` delegates to `offsetSet()`), verify whether each extension invokes the property write path for public properties and `__set()`/`offsetSet()` proxies when assigning fetched columns, and whether `RowGateway` constructor arguments (primary key, table, adapter) can be supplied safely per row or whether it stays on `mapRow()`. Keep ResultSet `mapRow()` for custom populate logic, inaccessible state without a write path, constructors that must not run or need per-row arguments, and Laminas Hydrator configurations. Fall back to ResultSet `mapRow()` for incompatible prototypes. Record per-driver constructor behavior in `docs/viability.md`. Document that native buffered re-iteration creates new objects, so cross-pass identity is not restored. Add per-driver tests for supported prototypes including `RowGateway` where viable, fallback, shared-driver prototype isolation, constructor order, and failure modes. | | |
| TASK-048 | Run the full phpdb verification on branch `2.0.x`: `composer check`, unit and integration suites, driver platform tests, named adapter tests, ResultSet generator tests, driver buffering tests, native row prototype tests, retained gateway and feature tests, schema-aware identifier tests, and the live integration matrix for MySQL, MariaDB (where supported), PostgreSQL, and SQLite per REQ-025. Confirm the R&D commit ancestry is visible in `git log 2.0.x` and mark the R&D phase complete in `docs/viability.md`. | | |
| TASK-049 | In `phpdb` branch `2.0.x`, carry the already implemented phpdb-parser schema support (`src/SchemaInterface.php`, `src/SchemaFactory.php`, `src/TableIdentifier.php`, `src/TableIdentifierInterface.php`, and tests) into phpdb with `PhpDb\` ownership. Preserve the contract: `SchemaInterface` marker for string-backed schema enums with unprefixed table-name case values and the `NAME` schema constant (`''` means connection default); `SchemaFactory` call-time and configured prefix, separator, schema, and backup precedence; and the accessor contract required by consumers (`getTable()`, `getSchema()`, `getPrefix()`, `getSeparator()`, `getUnprefixedTable()`, `getTableAndSchema()`, `SEPARATOR`). Keep `SchemaFactory` returning the schema-aware `TableIdentifierInterface` implementation accepted by `QueryBuilder`, AST nodes, gateways, and DDL. Record in `docs/migration.md` that webware drops its copies and consumes phpdb 2.x. Confirm phpdb `composer.json` contains no webware package in `require` or `require-dev` and no phpdb test imports a webware class. | | |

## 3. Alternatives

- **ALT-001**: Refactor `phpdb-sql92` into `phpdb-sql2023` with a parser. Rejected because
  `phpdb-sql92` is a small conformance platform and belongs to the 0.6.x line; the new layer is
  greenfield and must not carry old concepts. `phpdb-sql92` is left untouched.
- **ALT-002**: Keep the existing `PhpDb\Sql\*` builder implementations as the AST. Rejected
  because they are mutable, interleave rendering with state, and cannot represent SQL:2023
  constructs. Their class names migrate to this package, but their implementation is redesigned.
  **Reopened for discussion under SEAM-001**: retaining the proven ergonomic public surface
  while replacing its internals is a candidate; the rejection applies to keeping the old
  implementations.
- **ALT-003**: Keep the SQL classes in phpdb core and put the parser in a separate `PhpDb\Parser\`
  namespace. Rejected because 2.0 moves the SQL layer out of core into this package; duplicating
  the historical names or building a shim would contradict the greenfield goal.
- **ALT-004**: Generate the parser from a grammar (ANTLR, lemon, or similar). Rejected because of
  the runtime or generated-code dependency and poor control of source spans and error messages.
  Hand-written recursive descent plus Pratt gives precise spans and no dependency.
- **ALT-005**: Use inheritance decorators that extend `Select` and override rendering as in 0.6.x.
  Rejected because it is not the decorator pattern, breaks substitutability, and allows only one
  decorator per node type. `PlatformDecoratorInterface` wrapping `PlatformInterface` is chosen.
- **ALT-006**: Keep platform-side `quoteValue()` and let platforms escape values. Rejected because
  a guarantee against injection cannot rest on escaping; values are parameters only.
- **ALT-007**: Parse MySQL and PostgreSQL SQL back into the AST. Rejected for version 1; standard
  SQL in, platform SQL out.

### Open builder-surface seams

The builder DX review recorded nine open decisions in `docs/architecture.md` section 13:
SEAM-001 (public builder surface), SEAM-002 (qualified column construction), SEAM-003 (table
aliases), SEAM-004 (ordering with `SortDirection`), SEAM-005 (predicate ergonomics), SEAM-006
(join conditions), SEAM-007 (builder table binding), SEAM-008 (execution convenience), and
SEAM-009 (public `Expression` construction). They are questions for decision, not settled
alternatives. The inheritance-based `Value\*` model and public usability of `Expression` are
fixed constraints.

## 4. Dependencies

- **DEP-001**: PHP 8.4.1 or newer on every supported matrix leg.
- **DEP-002**: `php-db/phpdb-qa-tools` 0.1.x-dev is installed with `composer require --dev`
  (Composer `require-dev`, never `require`) for the shared Mago configuration, PHPUnit baseline,
  and reusable CI workflow. Its Mago pin is currently 1.70.1 and is bumped in qa-tools, never in
  this repository.
- **DEP-003**: `phpunit/phpunit` and `infection/infection` as development dependencies.
- **DEP-004**: Sibling repositories `phpdb-mysql`, `phpdb-pgsql`, and `phpdb-sqlite` for Phase 6.
- **DEP-005**: The baseline and per-platform support snapshots in `docs/sql-2023-baseline.md` and
  `docs/platforms/` for Phase 6 data providers.
- **DEP-006**: Migration handoff only, not a code dependency: after phpdb 2.0 carries the
  phpdb-parser implementations of `PhpDb\SchemaInterface`, `PhpDb\SchemaFactory`, and
  `PhpDb\Sql\TableIdentifier` (TASK-049), `webware/webware-phpdb` removes its copies and consumes
  phpdb 2.x. php-db must not add a `require` or `require-dev` entry for any webware package, and
  no verification of the webware consumer is run from php-db.

## 5. Files

- **FILE-001**: `composer.json`, `mago.toml`, `phpunit.xml.dist`, `infection.json5.dist`,
  `.gitattributes`, `.gitignore`, `.github/workflows/continuous-integration.yml` (package metadata,
  inherited tooling config, and the thin qa-tools caller workflow).
- **FILE-002**: `src/Exception/*.php` (exception hierarchy and named constructors).
- **FILE-003**: `src/SourceSpan.php`, `src/Platform/ServerVersion.php`, `src/Platform/SqlFeature.php`,
  `src/Platform/Capabilities.php` (value types and capability model).
- **FILE-004**: `src/ParameterContainer.php`, `src/CompiledStatement.php`, `src/Platform/CompileContext.php`.
- **FILE-005**: `src/Argument/Identifier.php`, `src/Argument/QualifiedIdentifier.php`,
  `src/TableIdentifier.php` (REQ-028), `src/Argument/Value.php`,
  `src/Argument/Placeholder.php`, `src/Argument/Literal.php`,
  `src/Literal/TypedLiteral.php` and `src/Literal/LiteralInterface.php`,
  `src/Expression.php`, `src/Literal.php`, `src/TrustedSql.php`.
- **FILE-020**: `src/TypeInterface.php`, `src/ValueInterface.php`, the SQL-92-only
  `src/Type/*.php` base descriptors including `IntervalQualifier`, and `src/Value/*.php` value
  classes extending matching `Type\*` classes and implementing `ValueInterface`, with
  `test/unit/Type/TypeVocabularyTest.php` and `test/unit/Type/IntervalQualifierTest.php`. No
  `src/ParameterType.php` enum and no `src/ParameterTypeMap.php` exist.
- **FILE-006**: `src/SqlInterface.php`, `src/Wildcard.php`, `src/QueryBuilder.php`, `src/Select.php`,
  `src/Combine.php`, `src/Insert.php`, `src/Update.php`, `src/Delete.php`,
  `src/Predicate/*.php`, `src/Ddl/*.php`.
- **FILE-007**: `src/Lexer.php`, `src/Token.php`, `src/TokenType.php`, keyword table
  `src/Keyword.php`, `src/ExpressionParser.php`, `src/StatementParser.php`.
- **FILE-008**: `src/Platform/PlatformInterface.php`, `src/Platform/PlatformDecoratorInterface.php`,
  `src/Platform/PlatformFactoryInterface.php`, `src/Platform/AbstractPlatform.php`,
  `src/Platform/Platform.php`, `src/Platform/RewritePlatform.php`,
  `src/Platform/AstRewriterInterface.php`, `src/Platform/GuardPlatform.php`.
- **FILE-009**: Driver package files in each package's own namespace: `phpdb-mysql` (`PhpDb\Mysql\*`)
  `src/Sql/Platform.php`, `src/Sql/Capabilities.php`, `src/Sql/Type/*.php`, `src/Sql/Value/*.php`,
  `src/Sql/Rewriter/FetchFirstToLimit.php`, `src/Sql/Rewriter/OffsetWithoutLimit.php`,
  `src/Pdo/Connection.php` (typed `Pdo\Mysql` resource), `src/Container/SqlPlatformFactory.php`,
  `src/ConfigProvider.php`; the matching paths in `phpdb-pgsql` (`PhpDb\Pgsql\*`) and
  `phpdb-sqlite` (`PhpDb\Sqlite\*`) using `Pdo\Pgsql` and `Pdo\Sqlite`. No `ParameterTypeMap.php`
  exists in any driver package.
- **FILE-010**: `test/unit/**`, `test/security/**`, and per-driver `test/unit/Sql/**`.
- **FILE-011**: `docs/viability.md` (requirement verdict table and migration record).
- **FILE-012**: phpdb 2.0 core named adapter files: `src/Container/AbstractAdapterInterfaceFactory.php`,
  `src/ConfigProvider.php`, and named adapter tests under `test/unit/Container/` and
  `test/integration/Container/`.
- **FILE-013**: phpdb 2.0 core ResultSet files: `src/ResultSet/ResultSetInterface.php`,
  `src/ResultSet/AbstractResultSet.php`, `src/ResultSet/ResultSet.php`,
  `src/ResultSet/ArrayResultSet.php`, `src/ResultSet/HydratingResultSet.php`,
  `src/ResultSet/ObjectResultSet.php`, `src/ResultSet/RowPrototypeResultSet.php`,
  `src/ResultSet/RowPrototypeInterface.php`; `src/ResultSet/RowBufferState.php` is removed.
- **FILE-014**: phpdb 2.0 core retained files: `src/TableGateway/**`, `src/RowGateway/**`,
  `src/Feature/FeatureInterface.php`, `src/Metadata/**` including driver `Metadata\Source`,
  `src/Adapter/Profiler/**`.
- **FILE-015**: Buffering contract files: `src/Adapter/Driver/ResultInterface.php`,
  `src/Adapter/Driver/Pdo/Result.php`, `phpdb-mysql/src/Result.php`, `phpdb-mysql/src/Statement.php`,
  `phpdb-pgsql/src/Result.php`, and driver Result buffering tests.
- **FILE-016**: Native row prototype files: `src/ResultSet/RowPrototypeConfig.php`,
  `src/Adapter/Driver/RowPrototypeAwareInterface.php`, `src/ResultSet/AbstractResultSet.php`,
  `src/Adapter/Driver/ResultInterface.php`, `src/Adapter/Driver/Pdo/Result.php`,
  `src/Adapter/Driver/Pdo/Statement.php`, `phpdb-mysql/src/Result.php`,
  `phpdb-mysql/src/Statement.php`, `phpdb-pgsql/src/Result.php`, and per-driver row prototype tests.
- **FILE-017**: Execution bridge and removal files: `src/QueryBuilder.php`, `src/Adapter/Adapter.php`,
  `src/Adapter/AdapterInterface.php`, `src/Adapter/Driver/DriverInterface.php`,
  `src/Adapter/Driver/StatementInterface.php`, `src/Adapter/Driver/ConnectionInterface.php`,
  removal of `src/Adapter/ParameterContainer.php`, `src/Adapter/Platform/PlatformInterface.php`,
  `src/Adapter/Platform/AbstractPlatform.php`, and `src/Adapter/Platform/Sql92.php`, and the new
  `src/Adapter/Platform/PlatformResolver.php`.
- **FILE-018**: Capability and grammar files: `src/Platform/SqlFeature.php`,
  `src/Platform/Capabilities.php`, `src/Keyword.php`, `phpdb-mysql/src/Sql/Capabilities.php`
  MariaDB flavor handling, `src/Polyfill/SortDirection.php`, and `docs/migration.md` (2.0 removal
  list).
- **FILE-019**: php-db-owned schema files implemented in phpdb-parser R&D and carried into phpdb
  2.0: `src/SchemaInterface.php`, `src/SchemaFactory.php`, `src/TableIdentifier.php`,
  `src/TableIdentifierInterface.php`, with tests under `test/unit/Schema/` and tests under
  `test/unit/` and `test/integration/` importing phpdb classes only after migration.

## 6. Testing

- **TEST-001**: Unit tests for every value type, identifier, literal, and raw SQL factory.
- **TEST-002**: Builder tests for immutable statements, predicate value wrapping, and node
  construction.
- **TEST-003**: Parser tests for expressions, SELECT, DML, DDL, source spans, and defensive limits.
- **TEST-004**: Round-trip tests asserting parse-render-parse structural equality.
- **TEST-005**: Fuzz corpus tests asserting malformed input never causes PHP errors or hangs.
- **TEST-006**: Platform tests for dispatch, parameter ordering, decorator delegation, capability
  rejection, and placement rejection.
- **TEST-007**: Driver platform tests for MySQL, PostgreSQL, and SQLite emission, capability
  profiles, rewriters, typed `Pdo\*` connection resources and factory construction, and
  driver-specific PDO method access.
- **TEST-008**: Capability matrix test data provider matching `docs/sql-2023-baseline.md` and
  `docs/platforms/`.
- **TEST-009**: Injection payload corpus test across every builder value position and platform.
- **TEST-010**: Adversarial identifier quoting tests and placeholder-count invariant tests.
- **TEST-011**: Mago guard fixture tests proving forbidden raw-node construction and SQL
  interpolation fail static analysis.
- **TEST-012**: Infection mutation run and coverage check in continuous integration.
- **TEST-013**: Migration handoff check: `git log 2.0.x` in phpdb shows the R&D commits, and the
  full phpdb suite passes after the final path and integration changes.
- **TEST-014**: Named adapter tests: `ReadAdapter` and `WriteAdapter` configured through
  `AbstractAdapterInterfaceFactory` resolve to separate adapters with separate platform instances;
  capabilities match each adapter's driver and `ServerVersion`; resolution by service name works
  for read/write split usage; `PlatformInterface` and platform classes expose no `getName()`.
- **TEST-015**: ResultSet generator tests: single pass over one-shot sources, repeated passes over
  arrays and natively buffered driver results, second-pass failure on unbuffered sources, row
  shapes per concrete result set, count, field count, empty source, and no ResultSet buffer API.
- **TEST-016**: Retained component tests: TableGateway and RowGateway operations through
  `CompiledStatement`, FeatureSet hooks, all retained TableGateway and RowGateway features, and
  named adapters used by gateways in read/write split configurations.
- **TEST-017**: Driver buffering tests: `ResultInterface::buffer()` and `isBuffered()` for mysqli
  (`store_result`, `data_seek`), pgsql (in-memory result, fetch-position reset), PDO (native
  mechanism or named unsupported-buffering exception), and the `buffer_results` option path.
- **TEST-018**: Native row prototype tests: per-driver fetch-object paths for compatible
  prototypes, including proxy `populate()`/`__set()` prototypes such as `RowGateway` where the
  extension supports it, constructor arguments and constructor order (PDO default versus
  `FETCH_PROPS_LATE`, mysqli properties-before-constructor), fallback to ResultSet `mapRow()` for
  incompatible prototypes, per-result prototype isolation on a shared driver, failure modes for
  property write path mismatch, and new objects per fetch on buffered re-iteration.
- **TEST-019**: Execution bridge tests: `QueryBuilder`, `AdapterInterface::prepareStatement()`,
  `executeStatement()`, `createStatement(?CompiledStatement)`, `StatementInterface::prepare()`,
  `execute()`, `setParameterContainer()`, binding from `Argument\Value` `TypeInterface`
  descriptors, and absence of removed raw methods and classes.
- **TEST-020**: Placeholder and literal tests: positional and named placeholders, mixed-style
  rejection, missing and extra bindings, repeated names, `maxParameters()`, typed literal
  descriptor and payload validation, quote doubling, and absence of public literal factories.
- **TEST-021**: Builder string tests: single-identifier interpretation, rejection of SQL fragments
  in expression positions, explicit qualified identifier parts, `limit()`/`offset()` lowering,
  and global `\SortDirection` enum use.
- **TEST-022**: Metadata tests: each driver metadata source builds compiled statements, runtime
  identifier quoting and parameter binding, `MetadataFeature`, and `RowGatewayFeature` primary key
  discovery.
- **TEST-023**: Profiler tests: `ProfileShape` SQL and `ParameterContainer` on the compiled path
  and traccio `SqlProfilerPanel` consumer keys.
- **TEST-024**: Capability and grammar tests: version detection and overrides, MySQL modes and
  MariaDB flavor, SQLite compile options and `maxParameters()`, `CORE` and optional feature tags,
  every version 1 grammar construct, keyword classification, identifier rules, trailing-token
  rejection, and deferred-feature exceptions.
- **TEST-025**: Live integration matrix against MySQL, MariaDB (where supported), PostgreSQL, and
  SQLite on wslc locally and Docker in CI.
- **TEST-026**: Schema-aware table identifier tests: `SchemaFactory` precedence and validation
  are covered in phpdb-parser R&D with `SchemaInterface`, `SchemaFactory`, and `TableIdentifier`
  tests under `test/unit/Schema/` and `test/unit/TableIdentifierTest.php`, including a
  factory-produced identifier flowing through `Select` compilation without string splitting.
  After migration to phpdb 2.0 the same tests extend to `QueryBuilder`, `Insert`, `Update`,
  `Delete`, `TableGateway`, `RowGateway`, and DDL; all table identifier accessors used by
  `SchemaFactory` and consumers are preserved, and tests import phpdb classes only, never webware
  classes.
- **TEST-027**: SQL type vocabulary tests: core `Type\*` descriptors cover only the SQL-92 base
  types and implement `TypeInterface`; declaration attributes are retained; invalid lengths,
  decimal digits and scale, fractional seconds precision, and interval qualifier precision
  combinations are rejected; `Value\*` classes extend matching `Type\*` classes and implement
  `ValueInterface`, inheriting `TypeInterface`; `Argument\Value` retains a `TypeInterface`
  descriptor instance and never uses a class-string.

## 7. Risks & Assumptions

- **RISK-001**: SQL:2023 is a large standard. Mitigation: version 1 declares a strict subset in
  REQ-008 and rejects everything else with `UnsupportedFeatureException`.
- **RISK-002**: A hand-written parser can crash or hang on hostile input. Mitigation: maximum input
  length, token count, and nesting depth, plus fuzz corpus tests.
- **RISK-003**: Driver capability profiles drift as vendors release versions. Mitigation: data
  provider tests keyed by `ServerVersion`, with the baseline and per-platform snapshots tracked
  in `docs/sql-2023-baseline.md` and `docs/platforms/`.
- **RISK-004**: A developer bypasses the invariant by constructing raw nodes or interpolating
  values. Mitigation: private raw constructors, `TrustedSql` factory allowlist, Mago guard rules,
  and code review checklist item.
- **RISK-005**: 0.6.x applications upgrading to 2.0 must adopt the new AST semantics with no shim.
  Mitigation: `PhpDb\Sql\` root keeps the class names, `docs/architecture.md` maps old classes to
  new behavior, and TASK-037 documents migration examples.
- **RISK-006**: A rewriter duplicates a node and changes parameter count. Mitigation: parameters
  are collected during emission and the emitter asserts placeholder count equals parameter count.
- **RISK-007**: R&D code may not transplant cleanly into the phpdb repository. Mitigation: keep
  the `PhpDb\Sql\` namespace and no dependency on old phpdb, list every final change in Phase 8,
  and verify the migrated branch in TASK-048.
- **RISK-008**: Named adapters using different drivers or server versions could resolve the wrong
  platform or share one platform instance. Mitigation: no global `PlatformInterface` alias,
  per-adapter `SqlPlatformFactory` resolution, and TEST-014.
- **RISK-009**: Replacing `Iterator` with `IteratorAggregate` in ResultSet and removing its
  `buffer()` and `isBuffered()` methods breaks callers that use direct iterator methods or buffer
  result sets. Mitigation: audit phpdb and webware usages during TASK-043, document the 2.0
  breaking change, cover generator behavior in TEST-015, and direct callers to
  `ResultInterface::buffer()` or the driver `buffer_results` option.
- **RISK-010**: Retained features depend on removed platform names or raw SQL, especially
  `SequenceFeature`. Mitigation: capability-based AST implementation in TASK-044 and TEST-016.
- **RISK-011**: Native buffering differs by driver; PDO may have no rewindable statement, and
  `HydratingResultSet` loses cross-pass object identity when ResultSet stops caching mapped rows.
  Mitigation: native capability tests in TEST-017, an explicit unsupported-buffering exception
  instead of a silent no-op, documented driver capabilities, and explicit caller or subclass
  memoization where identity is required.
- **RISK-012**: Native row prototype materialization depends on each extension's property write
  path (`__set()`/`offsetSet()` handling, typed properties, constructor order and arguments) and
  differs from custom `populate()` logic and Laminas Hydrator strategies; it is per result rather
  than per connection and does not restore cross-pass identity. Mitigation: opt-in capability with
  per-driver compatibility checks (including `RowGateway` where viable), constructor configuration
  through prototype options (`constructorArgs`, `FETCH_PROPS_LATE` on PDO), fallback to ResultSet
  mapping, tests in TEST-018, and explicit documentation.
- **RISK-013**: Carrying `PhpDb\SchemaInterface`, `PhpDb\SchemaFactory`, and the schema-aware
  `TableIdentifier` into phpdb 2.0 may ripple through AST, builder, gateway, and factory type
  hints, or drift from the contract webware consumers rely on. Mitigation: the implementation
  now lives in phpdb-parser R&D with the contract tests, AST and builder type hints use
  `TableIdentifierInterface`, the accessor and precedence contract is preserved in REQ-028 and
  TASK-049, php-db remains free of webware dependencies per DEP-006, and TEST-026 covers the seam.
- **ASSUMPTION-001**: The phpdb 2.0 branch removes its old `PhpDb\Sql\*` classes, incorporates
  the migrated parser code, and its adapters execute only prepared statements built from
  `CompiledStatement`.
- **ASSUMPTION-002**: Driver packages (`PhpDb\Mysql\*`, `PhpDb\Pgsql\*`, `PhpDb\Sqlite\*`) can
  register their `PhpDb\<Driver>\Container\SqlPlatformFactory` through `PhpDb\<Driver>\ConfigProvider`
  against the migrated SQL layer for per-adapter platform resolution.
- **ASSUMPTION-003**: PHP 8.4.1 is the minimum supported version for the 2.x/3.x line, providing property hooks for the Type and Value constraint API shape.
- **ASSUMPTION-004**: The `phpdb-parser` commit history can be imported into phpdb branch `2.0.x`
  with git subtree or an equivalent history-preserving merge.
- **ASSUMPTION-005**: Named adapters continue to be provided by `PhpDb\Container\AbstractAdapterInterfaceFactory`
  in phpdb core, and read/write split consumers such as webware message bus handlers resolve the
  named adapter service by name.
- **ASSUMPTION-006**: TableGateway, RowGateway, ResultSet, and Feature remain part of phpdb core in
  2.0, and changing `ResultSetInterface` to `IteratorAggregate` while moving buffering from
  ResultSet to `ResultInterface` are acceptable as 2.0 major breaking changes.
- **ASSUMPTION-007**: The factory layer can propagate a per-result row prototype option to the
  statement or result construction without making the prototype global driver state on a shared
  driver.

## 8. Related Specifications / Further Reading

- [Architecture draft](../docs/architecture.md)
- [ISO/IEC 9075:2023 SQL standard overview](https://en.wikipedia.org/wiki/SQL:2023)
- [PostgreSQL SQL conformance appendix](https://www.postgresql.org/docs/current/features-sql-standard.html)
- [PostgreSQL unsupported SQL features appendix](https://www.postgresql.org/docs/current/unsupported-features-sql-standard.html)
