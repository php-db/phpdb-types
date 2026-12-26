---
goal: Prove the phpdb-parser design viable as R&D in this repository, then migrate the proven SQL:2023 parser, AST, and platform compilation layer into php-db/phpdb branch 2.0.x with history preserved
version: 1.0
date_created: 2026-12-26
last_updated: 2026-12-26
owner: php-db
status: 'Planned'
tags: [architecture, feature, parser, sql, security]
---

# Introduction

![Status: Planned](https://img.shields.io/badge/status-Planned-blue)

This plan is R&D for phpdb 2.0 in the private `php-db/phpdb-parser` repository. The repository is a
viability sandbox: design, names, and package layout may change direction freely, and nothing is
published or promised as stable API. The goal is to prove the greenfield SQL layer viable: lexer,
parser, AST, builder API, platform compilation contract, standard SQL:2023 renderer, and
capability model. The former `PhpDb\Sql\*` classes are redesigned here as the AST and builder
model. The 0.6.x builder, the old decorator platform, and `phpdb-sql92` are not carried forward.
There is no compatibility bridge. Dialect packages supply the per-driver platform strategy.

When viability is proven, Phase 8 creates branch `2.0.x` in `php-db/phpdb` and migrates the code
and its git history there. Final paths, composer and autoload layout, core integration, and driver
changes are made in that branch, preserving the history of both repositories.

The governing design is in [docs/architecture.md](../docs/architecture.md). Every task below maps
to that document.

## 1. Requirements & Constraints

- **REQ-001**: The working R&D package is `php-db/phpdb-parser`, PSR-4 root namespace `PhpDb\Sql\`,
  requiring PHP `~8.3.0 || ~8.4.0 || ~8.5.0`. Final package layout is decided at migration.
- **REQ-002**: The package owns the migrated `PhpDb\Sql\*` classes (`Select`, `Insert`, `Update`,
  `Delete`, `Combine`, `Expression`, `Literal`, `TableIdentifier`, `Argument\*`, `Predicate\*`,
  `Ddl\*`), `Lexer`, `StatementParser`, `ExpressionParser`, the fluent AST builder API,
  `PlatformInterface`, `AbstractPlatform`, `CompiledStatement`, `ParameterContainer`,
  `Capabilities`, and `SqlFeature`.
- **REQ-003**: Parser input is standard SQL:2023 only. Dialect SQL is output only and is never
  parsed back.
- **REQ-004**: Compilation output is `CompiledStatement`, carrying SQL text with placeholders and a
  positional `ParameterContainer`. The new adapter path prepares and executes it.
- **REQ-005**: Driver packages each own their root namespace: `phpdb-mysql` supplies
  `PhpDb\Mysql\*`, `phpdb-pgsql` supplies `PhpDb\Pgsql\*`, and `phpdb-sqlite` supplies
  `PhpDb\Sqlite\*`. Each supplies `PhpDb\<Driver>\Sql\Platform`, `PhpDb\<Driver>\Sql\Capabilities`,
  rewriters, and `PhpDb\<Driver>\Container\SqlPlatformFactory` registered in
  `PhpDb\<Driver>\ConfigProvider` so phpdb resolves a platform per adapter. Driver packages do
  not register a global `PhpDb\Sql\Platform\PlatformInterface::class` alias. Shared contracts live
  only in `PhpDb\Sql\*`.
- **REQ-006**: During R&D the package has no runtime dependency on `php-db/phpdb` or on any driver
  package. It is a standalone viability prototype; final package layout and integration are
  decided at migration into the phpdb `2.0.x` branch.
- **REQ-007**: Historical PhpDb names are retained at the `PhpDb\Sql\` root: `Select`, `Insert`,
  `Update`, `Delete`, `Combine`, `TableIdentifier`, `Expression`, `Literal`, `Predicate\*`,
  `Argument\*`, `Ddl\*`, `PlatformInterface`, `AbstractPlatform`, `PlatformDecoratorInterface`.
  `SqlFeature`, `CompiledStatement`, `Lexer`, `StatementParser`, and `ExpressionParser` are new.
- **REQ-008**: Version 1 grammar covers expressions, `SELECT` (CTEs, joins, grouping, windows,
  `ORDER BY`, `FETCH FIRST`/`OFFSET`, set operators), `INSERT`, `UPDATE`, `DELETE`, and basic
  `CREATE TABLE`, `ALTER TABLE`, `DROP TABLE` DDL.
- **REQ-009**: There is no compatibility bridge and no shim accepting 0.6.x SQL objects. The 0.6.x
  and 2.0 lines are not mixed; a 2.0 install has one implementation of `PhpDb\Sql\*`, supplied by
  the parser code eventually migrated into phpdb.
- **REQ-010**: Once viability is proven, create branch `2.0.x` in `php-db/phpdb` and migrate the
  parser code and its git history there. Final paths, composer and autoload layout, removal of the
  old SQL classes, and integration changes are applied in that branch.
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
  `PhpDb\ResultSet\*`, and the Feature system (`PhpDb\Feature\FeatureInterface`,
  `PhpDb\TableGateway\Feature\*`, `PhpDb\RowGateway\Feature\*`) with their historical namespaces.
  Gateways compile migrated `PhpDb\Sql\*` AST nodes through `PlatformInterface::compile()` to
  `CompiledStatement` and execute through the driver. No retained class reads
  `PlatformInterface::getName()` or builds raw SQL by string concatenation.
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
- **REQ-016**: Evaluate and support native row prototype materialization where a driver extension
  provides it: PDO `FETCH_CLASS` with `constructorArgs` and optional `PDO::FETCH_PROPS_LATE`
  (constructor before properties; without it properties are set before the constructor),
  `mysqli_result::fetch_object()` with class and constructor arguments (mysqli always sets
  properties before calling the constructor and has no props-late flag), and
  `pg_fetch_object()`. The prototype is passed per statement or result from the factory layer,
  never as global driver state, and its configuration carries the class name, constructor
  arguments, and the props-late choice where supported. It is opt-in for prototypes whose shape
  the extension can populate, which typically includes proxy `populate()` classes such as
  `RowGateway` whose `__set()` delegates to `offsetSet()`; compatibility is decided by prototype
  shape, constructor requirements, and per-driver verification. It falls back to ResultSet
  `mapRow()` for custom populate logic, inaccessible state without a write path, constructors that
  must not run or need per-row arguments, or generic Laminas Hydrator configurations, and it does
  not restore cross-pass object identity.
- **SEC-001**: No public or protected method on parser or platform classes accepts a PHP value and
  returns SQL text. `quoteValue()` and `quoteTrustedValue()` have no counterpart in the new line.
- **SEC-002**: Every runtime value is an `Argument\Value` node. The emitter writes a placeholder
  and appends the value to the `CompileContext` parameter buffer. Values reach execution only
  through `CompiledStatement::getParameterContainer()`.
- **SEC-003**: `Argument\Literal` renders only `int`, `bool`, `null`, and parser-validated numeric
  tokens. There is no string literal factory. Strings are always `Argument\Value` parameters.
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
- **CON-003**: Do not use SQL:2023 features as the conformance baseline. The lowest common
  denominator is SQL-92 core; later features are capability-tagged and optional.
- **CON-004**: No code generation for the parser and no runtime dependency outside PHP core.
- **CON-005**: This repository is an R&D sandbox. Breaking changes, renames, and direction changes
  are allowed without BC notice, and nothing is published to Packagist from here.
- **CON-006**: The open gaps recorded in `docs/architecture.md` section 12 must be resolved and
  converted into tasks before the affected implementation phase starts.
- **GUD-001**: Use `match` for discrete node and keyword dispatch instead of chained `if` blocks.
- **GUD-002**: Use named parameters for methods with more than one argument, and named constructors
  for exceptions (`forUnsupportedFeature`, `forInvalidPlacement`, and similar).
- **GUD-003**: Keep domain naming aligned with the historical PhpDb vocabulary wherever a
  historical class exists.
- **PAT-001**: Strategy pattern for `PlatformInterface`, one implementation per driver package,
  selected per adapter and never by a platform name string.
- **PAT-002**: True decorator pattern for `PlatformDecoratorInterface` implementations; a decorator
  wraps a platform and delegates, it never extends a statement node.
- **PAT-003**: Parser technique is hand-written lexer, recursive descent for statements, and Pratt
  expression parsing.
- **PAT-004**: ResultSet iteration uses PHP generators behind `IteratorAggregate` and stores no
  rows; buffering is delegated to `ResultInterface` and the native driver extension.

## 2. Implementation Steps

### Implementation Phase 1

- GOAL-001: Establish the package skeleton, tooling, exception contract, and foundational value
  types that every later phase uses.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-001 | Create `composer.json`: name `php-db/phpdb-parser`, description "SQL:2023 parser and platform compilation layer for php-db", license BSD-3-Clause, PHP `~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0`, PSR-4 `PhpDb\\Sql\\` -> `src/`, autoload-dev `PhpDbTest\\Sql\\` -> `test/unit/`, require-dev `phpunit/phpunit`, `infection/infection`, `php-db/phpdb-qa-tools`, and scripts `check`, `cs-check`, `cs-fix`, `static-analysis`, `test`, `test-coverage`, `mutation-test`. | | |
| TASK-002 | Create tooling files: `mago.toml` extending `vendor/php-db/phpdb-qa-tools/mago.toml` with `php-version = "8.3.0"` and source paths `src`, `test`; `phpunit.xml.dist` with a unit test suite over `./test/unit` and `./test/security`, strict output/deprecation flags, and `cacheDirectory=".phpunit.cache"`; `.gitattributes` export-ignore entries; `.github/workflows/continuous-integration.yml` PHP 8.3, 8.4, and 8.5 matrix running `composer check`. | | |
| TASK-003 | Create `src/Exception/ExceptionInterface.php`, `src/Exception/RuntimeException.php`, `src/Exception/InvalidArgumentException.php`, and `src/Exception/UnsupportedFeatureException.php`. Implement named constructors `forUnsupportedFeature(SqlFeature $feature, ?SourceSpan $span, ?string $platformName = null)`, `forInvalidPlacement(string $position, string $nodeClass, ?SourceSpan $span = null)`, and `forPlaceholderCountMismatch(int $emitted, int $collected)`. | | |
| TASK-004 | Create `src/SourceSpan.php` with readonly `startLine`, `startColumn`, `endLine`, `endColumn`, and `src/Platform/ServerVersion.php` parsing `major.minor.patch` with named constructor `fromString(string $version)`. Add unit tests in `test/unit/SourceSpanTest.php` and `test/unit/Platform/ServerVersionTest.php`. | | |
| TASK-005 | Create `src/Platform/SqlFeature.php` as a string-backed enum with cases for `F292`, `F868`, `T054`, `T055`, `T056`, `T081`, `T133`, `T626`, `T662`, `T801`, `T802`, `T803`, `T811` to `T814`, `T860` to `T864`, `T879` to `T882`, plus `MERGE` and `PROPERTY_GRAPH`. Create `src/Platform/Capabilities.php` with readonly `supports(SqlFeature $feature): bool` over an explicit feature list. | | |
| TASK-006 | Create `src/ParameterContainer.php` as a readonly positional collection of bound values implementing `Countable` and `IteratorAggregate` with `toArray(): array`, and `src/CompiledStatement.php` with `getSql(): string` and `getParameterContainer(): ParameterContainer`. Create `src/Platform/CompileContext.php` with `addParameter(Argument\Value $value): void`, `nextPlaceholder(): string` delegated to the platform, and `parameterContainer(): ParameterContainer`. | | |

### Implementation Phase 2

- GOAL-002: Implement the identity, parameter, literal, and raw-SQL node model that carries the
  injection invariant.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-007 | Create `src/Argument/Identifier.php` holding one unquoted name with `getName(): string`, `src/Argument/QualifiedIdentifier.php` constructed only from an explicit list of `Identifier` parts with `getParts(): array`, and `src/TableIdentifier.php` supporting schema, table, and alias through explicit constructors. Parsing dotted strings is not provided on any identifier class. | | |
| TASK-008 | Create `src/Argument/Value.php` as the parameter node holding `mixed $value` and `?ParameterType $type`; create `src/ParameterType.php` enum with `String`, `Integer`, `Float`, `Boolean`, `Binary`, `Date`, `DateTime`, `Time`, and `LargeObject`. Add unit tests confirming arbitrary strings, objects, and SQL fragments remain encapsulated and expose no SQL string. | | |
| TASK-009 | Create `src/Argument/Literal.php` with named constructors `fromInt(int $value)`, `fromBool(bool $value)`, `fromNull()`, and `fromValidatedNumeric(string $digits)` that accepts only `/^[+-]?[0-9]+(\.[0-9]+)?$/` and is documented as parser-only. No string factory exists. Add `test/unit/Argument/LiteralTest.php` covering rejection of string input and rejection of invalid numeric text. | | |
| TASK-010 | Create `src/Expression.php` and `src/Literal.php` as the raw-SQL nodes with private constructors and static factories restricted to `src/TrustedSql.php` (`TrustedSql::expression(string $sql): Expression`, `TrustedSql::literal(string $sql): Literal`). Mark both `@internal` for construction and add the Mago guard rule forbidding `new Expression`, `new Literal`, and `TrustedSql` outside `src/TrustedSql.php`, `src/StatementParser.php`, and `src/ExpressionParser.php`. | | |
| TASK-011 | Add `test/unit/Argument/IdentifierTest.php` proving quote characters, dots, and whitespace remain part of one identifier name and are not split or interpreted before platform quoting. | | |

### Implementation Phase 3

- GOAL-003: Implement immutable AST statement nodes and the fluent construction API under the
  historical names.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-012 | Create `src/SqlInterface.php` as the marker implemented by every statement and expression node, and `src/Select.php` and `src/Combine.php`. `Select` exposes fluent immutable methods with historical names `columns(array $columns, bool $prefixColumnsWithTable = true)`, `from(array\|string\|TableIdentifier $table)`, `join(...)`, `where(...)`, `group(...)`, `having(...)`, `order(...)`, `limit(int\|Argument\Literal $limit)`, `offset(int\|Argument\Literal $offset)`, `quantifier(...)`, and `combine(Select $select, string $type, string $modifier = '')`, each returning a new instance. | | |
| TASK-013 | Create predicate nodes in `src/Predicate/`: `PredicateInterface`, `Operator`, `In`, `NotIn`, `Between`, `NotBetween`, `Like`, `NotLike`, `IsNull`, `IsNotNull`, `Exists`, and a boolean set node `PredicateSet` with `AND` and `OR` combinations. Value operands are wrapped in `Argument\Value` by the node constructors. | | |
| TASK-014 | Create DML nodes `src/Insert.php`, `src/Update.php`, and `src/Delete.php` using fluent immutable methods with historical names `values(array $values)`, `columns(array $columns)`, `set(array $set)`, `where(...)`, and `returning` is excluded because it is not in the SQL:2023 version 1 scope. | | |
| TASK-015 | Create DDL nodes `src/Ddl/CreateTable.php`, `src/Ddl/AlterTable.php`, `src/Ddl/DropTable.php`, `src/Ddl/Column/Column.php`, `src/Ddl/Column/Integer.php`, `src/Ddl/Column/BigInteger.php`, `src/Ddl/Column/Varchar.php`, `src/Ddl/Column/Text.php`, `src/Ddl/Column/Boolean.php`, `src/Ddl/Column/Decimal.php`, `src/Ddl/Column/Date.php`, `src/Ddl/Column/Timestamp.php`, `src/Ddl/Constraint/PrimaryKey.php`, `src/Ddl/Constraint/UniqueKey.php`, `src/Ddl/Constraint/ForeignKey.php`, `src/Ddl/Constraint/Check.php`, and `src/Ddl/Index/Index.php`. | | |
| TASK-016 | Add `test/unit/SelectTest.php`, `test/unit/InsertTest.php`, `test/unit/UpdateTest.php`, `test/unit/DeleteTest.php`, and `test/unit/Ddl/CreateTableTest.php` proving immutability, that predicate values become `Argument\Value`, and that no string value is ever stored as a raw node. | | |

### Implementation Phase 4

- GOAL-004: Implement the SQL:2023 subset lexer, expression parser, and statement parser with
  source spans and defensive limits.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-017 | Create `src/Lexer.php`, `src/Token.php`, and `src/TokenType.php`. Tokens carry `SourceSpan`. Lex identifiers, double-quoted identifiers, single-quoted string literals with doubled-quote escape, numeric literals, operators, punctuation, SQL comments, `?` positional parameter markers, and `:name` named parameter markers. Enforce configurable maximum input length and token count. | | |
| TASK-018 | Create `src/ExpressionParser.php` using Pratt parsing with explicit binding powers for `OR`, `AND`, `NOT`, comparisons, `IS [NOT] NULL`, `[NOT] IN`, `[NOT] BETWEEN`, `[NOT] LIKE`, arithmetic, concatenation, `CASE`, `CAST`, function calls, subqueries, and parenthesised expressions. Every parameter marker produces `Argument\Value` with a placeholder identity; string tokens produce `Argument\Value` for comparison literals or a node with a literal value that is never emitted as SQL text. | | |
| TASK-019 | Create `src/StatementParser.php` with `parse(string $sql): SqlInterface`. Implement `SELECT`: `WITH [RECURSIVE]`, `DISTINCT`, select list and aliases, `FROM`, joins, `WHERE`, `GROUP BY`, `HAVING`, window functions with `OVER` and frames, `ORDER BY` with `NULLS FIRST` and `NULLS LAST`, `FETCH FIRST ... ROWS ONLY`, `OFFSET`, and `UNION`, `INTERSECT`, `EXCEPT` with `ALL` and `DISTINCT`. | | |
| TASK-020 | Extend `StatementParser` with `INSERT` (values and `INSERT ... SELECT`), `UPDATE`, and `DELETE`, including subqueries and parameter markers. | | |
| TASK-021 | Extend `StatementParser` with `CREATE TABLE`, `ALTER TABLE`, and `DROP TABLE`, the column types from TASK-015, and table constraints. | | |
| TASK-022 | Create `src/Exception/ParseException.php` extending `RuntimeException` with `getSourceSpan(): SourceSpan` and named constructors `forUnexpectedToken(Token $token, array $expected)`, `forUnsupportedFeature(SqlFeature $feature, SourceSpan $span)`, and `forLimitExceeded(string $limitName, int $limit)`. | | |
| TASK-023 | Add parser test suites under `test/unit/Parser/` for expressions, SELECT, DML, DDL, spans on errors, and resource limits. Add `test/unit/Parser/RoundTripTest.php` asserting parse-render-parse structural equality for the corpus, and `test/unit/Parser/LexerFuzzTest.php` with a deterministic corpus of malformed input asserting only `ParseException` or a valid AST, never a PHP error or hang. | | |

### Implementation Phase 5

- GOAL-005: Implement the standard SQL:2023 platform, the compilation pipeline, and the strategy
  and decorator contracts.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-024 | Create `src/Platform/PlatformInterface.php` with `getCapabilities(): Capabilities` and `compile(SqlInterface $sqlObject): CompiledStatement` only; no `getName()`. Create `src/Platform/PlatformDecoratorInterface.php` extending `PlatformInterface` with `setDecoratedPlatform(PlatformInterface $platform): void`. | | |
| TASK-025 | Create `src/Platform/AbstractPlatform.php`. Its `compile()` creates `CompileContext`, dispatches by node class with `match` to one protected `process*` method per node type, emits standard SQL:2023 text, collects parameters through `CompileContext::addParameter()`, and returns `CompiledStatement`. It exposes no value-quoting method. | | |
| TASK-026 | Create concrete `src/Platform/Platform.php` extending `AbstractPlatform` as the standard SQL:2023 platform, with no `getName()`, plus `src/Platform/RewritePlatform.php` and `src/Platform/AstRewriterInterface.php` for ordered AST-to-AST rewrites that delegate to the inner platform. | | |
| TASK-027 | Create `src/Platform/GuardPlatform.php`. Before delegating, walk the AST and throw `UnsupportedFeatureException` for nodes whose `SqlFeature` is not in `getCapabilities()`, and `InvalidArgumentException::forInvalidPlacement()` for `Argument\Value` in identifier or keyword positions. | | |
| TASK-028 | Add `test/unit/Platform/AbstractPlatformTest.php`, `test/unit/Platform/PlatformDecoratorTest.php`, and `test/unit/Platform/GuardPlatformTest.php` covering dispatch, parameter ordering, placeholder count assertion, decorator delegation, capability rejection, and invalid placement rejection. | | |

### Implementation Phase 6

- GOAL-006: Provide the first three driver platforms and their capability profiles in the driver
  packages.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-029 | In `phpdb-mysql`, which owns `PhpDb\Mysql\*`, create `PhpDb\Mysql\Sql\Platform` extending `PhpDb\Sql\Platform\AbstractPlatform` with backtick identifier quoting, `?` placeholders, MySQL type spellings, and MySQL function names. Create `PhpDb\Mysql\Sql\Capabilities` keyed by `ServerVersion`, `PhpDb\Mysql\Sql\Rewriter\FetchFirstToLimit`, `PhpDb\Mysql\Sql\Rewriter\OffsetWithoutLimit`, `PhpDb\Mysql\Sql\ParameterTypeMap`, and `PhpDb\Mysql\Container\SqlPlatformFactory`; register the factory in `PhpDb\Mysql\ConfigProvider` for per-adapter platform resolution (no `PlatformInterface::class` alias). | | |
| TASK-030 | In `phpdb-pgsql`, which owns `PhpDb\Pgsql\*`, create `PhpDb\Pgsql\Sql\Platform` with double-quote identifier quoting, `?` placeholders, PostgreSQL type spellings, and PostgreSQL function names; `PhpDb\Pgsql\Sql\Capabilities` keyed by version with `NULLS NOT DISTINCT` from 15, `ANY_VALUE` and underscore literals from 16; and `PhpDb\Pgsql\Container\SqlPlatformFactory` registered in `PhpDb\Pgsql\ConfigProvider` for per-adapter resolution. | | |
| TASK-031 | In `phpdb-sqlite`, which owns `PhpDb\Sqlite\*`, create `PhpDb\Sqlite\Sql\Platform` with double-quote identifier quoting, `?` placeholders, SQLite type affinity mapping, and SQLite function names; `PhpDb\Sqlite\Sql\Capabilities` reflecting the SQLite column of the research matrix; and `PhpDb\Sqlite\Container\SqlPlatformFactory` registered in `PhpDb\Sqlite\ConfigProvider` for per-adapter resolution. | | |
| TASK-032 | Add per-driver unit tests in each driver package under `test/unit/Sql/PlatformTest.php`, `test/unit/Sql/CapabilitiesTest.php`, `test/unit/Sql/RewriterTest.php`, and `test/unit/Container/SqlPlatformFactoryTest.php` asserting the factory builds a platform for a driver instance and `ServerVersion`. Add a shared data provider in phpdb-parser `test/unit/Platform/CapabilityMatrixTest.php` asserting the Feature x Platform expectations from the research matrix. | | |

### Implementation Phase 7

- GOAL-007: Prove the security invariant across the full surface and record the R&D viability
  verdict.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-033 | Create `test/security/InjectionPayloadCorpusTest.php` and `test/security/InjectionPayloadCorpus.php`. Payloads include single and double quotes, backslash, null byte, line comment, block comment, semicolon, UNION SELECT fragment, and closing parentheses. For every builder value position and every platform, assert the emitted SQL string is byte-identical regardless of payload and the payload appears only in `CompiledStatement::getParameterContainer()`. | | |
| TASK-034 | Create `test/security/IdentifierQuotingTest.php` feeding adversarial identifier names to each platform and asserting quote-character doubling and no structural change. Create `test/security/PlaceholderInvariantTest.php` asserting every emitted placeholder has exactly one parameter and no compiled statement exposes a value-rendering API. | | |
| TASK-035 | Add Mago guard rules: forbid `Expression`, `Literal`, and `TrustedSql` construction outside the allowlisted files; forbid `string` interpolation or concatenation in constructors of SQL-bearing nodes and in `AbstractPlatform` protected `process*` methods. Verify `mago guard` fails on a fixture that violates each rule. | | |
| TASK-036 | Run full verification: `composer check` on PHP 8.3, 8.4, and 8.5; PHPUnit unit and security suites; Infection mutation run on `src/`; confirm no `quoteValue` or `quoteTrustedValue` exists in `src/`. | | |
| TASK-037 | Finalize `README.md` and `docs/architecture.md` with parser, platform compilation, driver integration, and 0.6.x to 2.0 migration examples. Record the viability verdict in `docs/viability.md`, one pass or fail row per `REQ-`, `SEC-`, `CON-`, and `PAT-` identifier in this plan. Do not publish or tag from this R&D repository. | | |

### Implementation Phase 8

- GOAL-008: On a proven viability verdict, migrate the design into `php-db/phpdb` branch `2.0.x`
  with history preserved and apply the required integration changes there.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-038 | Review `docs/viability.md` with the owner. Proceed only when every requirement row passes and the owner approves migration. Record the approval date in `docs/viability.md`. | | |
| TASK-039 | Create branch `2.0.x` in `php-db/phpdb` from the `0.6.x` default branch. Record the base commit hash in `docs/viability.md`. | | |
| TASK-040 | Import the `phpdb-parser` history into the `phpdb` `2.0.x` branch with a history-preserving method: a `git subtree` merge of the R&D repository or an equivalent merge commit that retains the R&D commit ancestry. Record the exact procedure and resulting merge commit hash in `docs/viability.md`. | | |
| TASK-041 | In `phpdb` branch `2.0.x`, move the parser source to its final paths, update `composer.json` autoload and scripts, remove the old `PhpDb\Sql\*` classes and old platform decorators, update adapters and core execution to consume `CompiledStatement`, and update driver packages to register their `PhpDb\<Driver>\Container\SqlPlatformFactory` with `PhpDb\<Driver>\ConfigProvider`. Remove any `getName()` from platform interfaces and classes. | | |
| TASK-042 | In `phpdb` branch `2.0.x`, retain and adapt named adapter support: `PhpDb\Container\AbstractAdapterInterfaceFactory` registered under `abstract_factories` in `PhpDb\ConfigProvider`, config entries under `PhpDb\ConfigProvider::NAMED_ADAPTER_KEY` (`adapters`). Each named adapter builds its own driver and platform through `PhpDb\<Driver>\Container\SqlPlatformFactory`, with no global `PlatformInterface::class` alias. Add tests configuring `ReadAdapter` and `WriteAdapter`, asserting separate adapters and platform instances, capabilities matching each adapter's driver and `ServerVersion`, resolution by service name as used by webware message bus handlers, and absence of `PlatformInterface::getName()`. | | |
| TASK-043 | In `phpdb` branch `2.0.x`, refactor `PhpDb\ResultSet\*` to generators and remove userland buffering: make `ResultSetInterface` extend `IteratorAggregate` and `Countable`; implement `AbstractResultSet::getIterator(): Traversable` as a fresh generator that maps each source row through `mapRow()`; remove `buffer()`, `isBuffered()`, `RowBufferState`, `$bufferedRows`, `HOLDS_MAPPED_ROWS`, the derived buffering booleans, and the manual `rewind`, `valid`, `next`, `key`, `current` methods and position fields. Preserve `initialize()`, clone, `getFieldCount()`, `toArray()`, `getDataSource()`, `count()` delegation, and row shapes for `ResultSet`, `ArrayResultSet`, `ObjectResultSet`, `HydratingResultSet`, and `RowPrototypeResultSet`. `HydratingResultSet` rehydrates per pass; the old same-object identity across passes is dropped. | | |
| TASK-044 | In `phpdb` branch `2.0.x`, retain `PhpDb\TableGateway\*`, `PhpDb\RowGateway\*`, and `PhpDb\Feature\FeatureInterface` with historical namespaces. Adapt `AbstractTableGateway`, `TableGateway`, `AbstractRowGateway`, and `RowGateway` to build migrated `PhpDb\Sql\*` AST nodes and compile them through `PlatformInterface::compile()` to `CompiledStatement`, then prepare and execute through the driver. Adapt `TableGateway\Feature\*` and `RowGateway\Feature\*` (`FeatureSet`, `AbstractFeature`, `EventFeature`, `GlobalAdapterFeature`, `MetadataFeature`, `PrimaryReplicaFeature`, `MasterSlaveFeature`, `RowGatewayFeature`, `SequenceFeature`) to the new contracts. Replace `SequenceFeature` platform-name branching and raw SQL with `SqlFeature` capabilities and AST-built statements. Map read/write split features to named adapters where applicable. | | |
| TASK-045 | Add and port regression tests for retained components in `phpdb` branch `2.0.x`: `test/unit/ResultSet/` and `test/integration/ResultSet/` for single pass over one-shot sources, repeated passes over arrays and natively buffered driver results, second-pass failure over unbuffered sources, row shapes, count, field count, empty source, and absence of a ResultSet buffer API; `test/unit/TableGateway/`, `test/unit/RowGateway/`, and integration tests for select/insert/update/delete, `RowGateway::save()`/`delete()`, `FeatureSet` hooks, `RowGatewayFeature` with `RowPrototypeResultSet`, `EventFeature`, `MetadataFeature`, `PrimaryReplicaFeature`, and `SequenceFeature`; named adapter tests with gateways in a read/write configuration. | | |
| TASK-046 | In `phpdb` branch `2.0.x` and the driver packages, make `PhpDb\Adapter\Driver\ResultInterface` the single buffering owner: keep `buffer(): void` and `isBuffered(): bool` as the contract. mysqli uses native `store_result()` and `data_seek(0)` and throws when buffering is requested after iteration started; pgsql reports `isBuffered()` true and resets the fetch position on rewind; PDO uses a native mechanism where its driver provides one or throws a named unsupported-buffering exception instead of a silent no-op. Keep the `buffer_results` option flowing through driver and statement construction. Add driver Result buffering tests. | | |
| TASK-047 | Spike and, if viable, implement native row prototype materialization in `phpdb` branch `2.0.x` and the driver packages: add an opt-in per-statement or per-result row prototype option propagated from the factory layer (never global driver state), carrying class name, constructor arguments, and the props-late choice where supported. Evaluate PDO `FETCH_CLASS` with `constructorArgs` and optional `PDO::FETCH_PROPS_LATE` (default: properties before constructor; `FETCH_PROPS_LATE`: constructor before properties; no flag skips the constructor for `FETCH_CLASS`), mysqli `mysqli_result::fetch_object($class, $constructorArgs)` (always properties before constructor; no props-late flag), and pgsql `pg_fetch_object()` including its constructor order. Define compatibility rules by prototype shape, not by whether `populate()` exists. Because `populate()` is usually a proxy (for example `RowGateway::__set()` delegates to `offsetSet()`), verify whether each extension invokes the property write path for public properties and `__set()`/`offsetSet()` proxies when assigning fetched columns, and whether `RowGateway` constructor arguments (primary key, table, adapter) can be supplied safely per row or whether it stays on `mapRow()`. Keep ResultSet `mapRow()` for custom populate logic, inaccessible state without a write path, constructors that must not run or need per-row arguments, and Laminas Hydrator configurations. Fall back to ResultSet `mapRow()` for incompatible prototypes. Record the chosen factory-layer configuration surface and per-driver constructor behavior in `docs/viability.md`. Document that native buffered re-iteration creates new objects, so cross-pass identity is not restored. Add per-driver tests for supported prototypes including `RowGateway` where viable, fallback, shared-driver prototype isolation, constructor order, and failure modes. | | |
| TASK-048 | Run the full phpdb verification on branch `2.0.x`: `composer check`, unit and integration suites, driver platform tests, named adapter tests, ResultSet generator tests, driver buffering tests, native row prototype tests, and retained gateway and feature tests. Confirm the R&D commit ancestry is visible in `git log 2.0.x` and mark the R&D phase complete in `docs/viability.md`. | | |

## 3. Alternatives

- **ALT-001**: Refactor `phpdb-sql92` into `phpdb-sql2023` with a parser. Rejected because
  `phpdb-sql92` is a small conformance platform and belongs to the 0.6.x line; the new layer is
  greenfield and must not carry old concepts. `phpdb-sql92` is left untouched.
- **ALT-002**: Keep the existing `PhpDb\Sql\*` builder implementations as the AST. Rejected
  because they are mutable, interleave rendering with state, and cannot represent SQL:2023
  constructs. Their class names migrate to this package, but their implementation is redesigned.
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

## 4. Dependencies

- **DEP-001**: PHP 8.3 or newer on every supported matrix leg.
- **DEP-002**: `php-db/phpdb-qa-tools` 0.1.x-dev for the shared Mago configuration.
- **DEP-003**: `phpunit/phpunit` and `infection/infection` as development dependencies.
- **DEP-004**: Sibling repositories `phpdb-mysql`, `phpdb-pgsql`, and `phpdb-sqlite` for Phase 6.
- **DEP-005**: The capability research matrix recorded in `docs/architecture.md` for Phase 6
  data providers.

## 5. Files

- **FILE-001**: `composer.json`, `mago.toml`, `phpunit.xml.dist`, `.gitattributes`, `.gitignore`,
  `.github/workflows/continuous-integration.yml` (package metadata and tooling).
- **FILE-002**: `src/Exception/*.php` (exception hierarchy and named constructors).
- **FILE-003**: `src/SourceSpan.php`, `src/Platform/ServerVersion.php`, `src/Platform/SqlFeature.php`,
  `src/Platform/Capabilities.php` (value types and capability model).
- **FILE-004**: `src/ParameterContainer.php`, `src/CompiledStatement.php`, `src/Platform/CompileContext.php`.
- **FILE-005**: `src/Argument/Identifier.php`, `src/Argument/QualifiedIdentifier.php`,
  `src/TableIdentifier.php`, `src/Argument/Value.php`, `src/ParameterType.php`,
  `src/Argument/Literal.php`, `src/Expression.php`, `src/Literal.php`, `src/TrustedSql.php`.
- **FILE-006**: `src/SqlInterface.php`, `src/Select.php`, `src/Combine.php`, `src/Insert.php`,
  `src/Update.php`, `src/Delete.php`, `src/Predicate/*.php`, `src/Ddl/*.php`.
- **FILE-007**: `src/Lexer.php`, `src/Token.php`, `src/TokenType.php`, `src/ExpressionParser.php`,
  `src/StatementParser.php`.
- **FILE-008**: `src/Platform/PlatformInterface.php`, `src/Platform/PlatformDecoratorInterface.php`,
  `src/Platform/AbstractPlatform.php`, `src/Platform/Platform.php`, `src/Platform/RewritePlatform.php`,
  `src/Platform/AstRewriterInterface.php`, `src/Platform/GuardPlatform.php`.
- **FILE-009**: Driver package files in each package's own namespace: `phpdb-mysql` (`PhpDb\Mysql\*`)
  `src/Sql/Platform.php`, `src/Sql/Capabilities.php`, `src/Sql/Rewriter/FetchFirstToLimit.php`,
  `src/Sql/Rewriter/OffsetWithoutLimit.php`, `src/Sql/ParameterTypeMap.php`,
  `src/Container/SqlPlatformFactory.php`, `src/ConfigProvider.php`; the matching paths in
  `phpdb-pgsql` (`PhpDb\Pgsql\*`) and `phpdb-sqlite` (`PhpDb\Sqlite\*`).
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
- **FILE-014**: phpdb 2.0 core retained gateway and feature files: `src/TableGateway/**`,
  `src/RowGateway/**`, `src/Feature/FeatureInterface.php`.
- **FILE-015**: Buffering contract files: `src/Adapter/Driver/ResultInterface.php`,
  `src/Adapter/Driver/Pdo/Result.php`, `phpdb-mysql/src/Result.php`, `phpdb-mysql/src/Statement.php`,
  `phpdb-pgsql/src/Result.php`, and driver Result buffering tests.
- **FILE-016**: Native row prototype files: `src/Adapter/Driver/ResultInterface.php`,
  `src/Adapter/Driver/Pdo/Result.php`, `src/Adapter/Driver/Pdo/Statement.php`,
  `phpdb-mysql/src/Result.php`, `phpdb-mysql/src/Statement.php`, `phpdb-pgsql/src/Result.php`, and
  per-driver row prototype tests.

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
  profiles, and rewriters.
- **TEST-008**: Capability matrix test data provider matching the published research matrix.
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

## 7. Risks & Assumptions

- **RISK-001**: SQL:2023 is a large standard. Mitigation: version 1 declares a strict subset in
  REQ-008 and rejects everything else with `UnsupportedFeatureException`.
- **RISK-002**: A hand-written parser can crash or hang on hostile input. Mitigation: maximum input
  length, token count, and nesting depth, plus fuzz corpus tests.
- **RISK-003**: Driver capability profiles drift as vendors release versions. Mitigation: data
  provider tests keyed by `ServerVersion`, with the matrix tracked in `docs/architecture.md`.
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
- **ASSUMPTION-001**: The phpdb 2.0 branch removes its old `PhpDb\Sql\*` classes, incorporates
  the migrated parser code, and its adapters execute only prepared statements built from
  `CompiledStatement`.
- **ASSUMPTION-002**: Driver packages (`PhpDb\Mysql\*`, `PhpDb\Pgsql\*`, `PhpDb\Sqlite\*`) can
  register their `PhpDb\<Driver>\Container\SqlPlatformFactory` through `PhpDb\<Driver>\ConfigProvider`
  against the migrated SQL layer for per-adapter platform resolution.
- **ASSUMPTION-003**: PHP 8.3 is the minimum supported version for the 2.x/3.x line.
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
