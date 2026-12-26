---
goal: Deliver version 1 of php-db/phpdb-parser, the greenfield SQL:2023 parser, AST, and platform compilation layer for the php-db 2.x/3.x line
version: 1.0
date_created: 2026-12-26
last_updated: 2026-12-26
owner: php-db
status: 'Planned'
tags: [architecture, feature, parser, sql, security]
---

# Introduction

![Status: Planned](https://img.shields.io/badge/status-Planned-blue)

This plan delivers version 1 of `php-db/phpdb-parser`, the SQL layer for the php-db 2.x/3.x line.
It is a greenfield package: it does not adopt the 0.6.x `PhpDb\Sql\*` builder, the old decorator
platform, or `phpdb-sql92`. It owns the lexer, parser, AST, builder API, platform compilation
contract, standard SQL:2023 renderer, capability model, and an optional compatibility bridge for
current `Expression`, `Predicate`, and `Literal` classes. Dialect packages supply the per-driver
platform strategy.

The governing design is in [docs/architecture.md](../docs/architecture.md). Every task below maps
to that document.

## 1. Requirements & Constraints

- **REQ-001**: The package is `php-db/phpdb-parser`, PSR-4 root namespace `PhpDb\Parser\`, requiring
  PHP `~8.3.0 || ~8.4.0 || ~8.5.0`.
- **REQ-002**: The package owns `Lexer`, `StatementParser`, `ExpressionParser`, AST nodes for the
  version 1 grammar, the fluent AST builder API, `PlatformInterface`, `AbstractPlatform`,
  `CompiledStatement`, `ParameterContainer`, `Capabilities`, `SqlFeature`, and `Compat\LegacyBridge`.
- **REQ-003**: Parser input is standard SQL:2023 only. Dialect SQL is output only and is never
  parsed back.
- **REQ-004**: Compilation output is `CompiledStatement`, carrying SQL text with placeholders and a
  positional `ParameterContainer`. The new adapter path prepares and executes it.
- **REQ-005**: Driver packages `phpdb-mysql`, `phpdb-pgsql`, and `phpdb-sqlite` each supply
  `PhpDb\<Driver>\Sql\Platform`, capabilities, rewriters, a container factory, and a `ConfigProvider`
  alias for `PhpDb\Parser\Platform\PlatformInterface::class`.
- **REQ-006**: The package has no runtime dependency on `php-db/phpdb` 0.6.x or on any driver
  package. Legacy classes may appear only in `suggest` and `require-dev` for bridge tests.
- **REQ-007**: Historical PhpDb names are used below the `PhpDb\Parser\` root: `Select`, `Insert`,
  `Update`, `Delete`, `Combine`, `TableIdentifier`, `Expression`, `Literal`, `Predicate\*`,
  `Argument\*`, `Ddl\*`, `PlatformInterface`, `AbstractPlatform`, `PlatformDecoratorInterface`,
  `SqlFeature` is new, `CompiledStatement` is new.
- **REQ-008**: Version 1 grammar covers expressions, `SELECT` (CTEs, joins, grouping, windows,
  `ORDER BY`, `FETCH FIRST`/`OFFSET`, set operators), `INSERT`, `UPDATE`, `DELETE`, and basic
  `CREATE TABLE`, `ALTER TABLE`, `DROP TABLE` DDL.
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
  `PhpDb\Parser\TrustedSql` or the parser. Mago guard rules forbid other construction sites.
- **SEC-006**: Parameters are collected during emission, not stored in nodes or carried through
  rewrites. The emitter asserts placeholder count equals parameter count.
- **SEC-007**: `GuardPlatform` rejects `Argument\Value` in non-parameter positions and rejects
  constructs outside `Capabilities` with `UnsupportedFeatureException` carrying feature id and
  `SourceSpan`. There is no best-effort fallback.
- **CON-001**: The root namespace must not be `PhpDb\Sql\`. The compatibility bridge must load
  legacy `PhpDb\Sql\*` classes in the same process as the new AST, which is impossible if both use
  the same fully qualified names.
- **CON-002**: Do not refactor or delete `phpdb-sql92`; it is outside the 2.x/3.x line.
- **CON-003**: Do not use SQL:2023 features as the conformance baseline. The lowest common
  denominator is SQL-92 core; later features are capability-tagged and optional.
- **CON-004**: No code generation for the parser and no runtime dependency outside PHP core.
- **GUD-001**: Use `match` for discrete node and keyword dispatch instead of chained `if` blocks.
- **GUD-002**: Use named parameters for methods with more than one argument, and named constructors
  for exceptions (`forUnsupportedFeature`, `forInvalidPlacement`, and similar).
- **GUD-003**: Keep domain naming aligned with the historical PhpDb vocabulary wherever a
  historical class exists.
- **PAT-001**: Strategy pattern for `PlatformInterface`, one implementation per driver package.
- **PAT-002**: True decorator pattern for `PlatformDecoratorInterface` implementations; a decorator
  wraps a platform and delegates, it never extends a statement node.
- **PAT-003**: Parser technique is hand-written lexer, recursive descent for statements, and Pratt
  expression parsing.

## 2. Implementation Steps

### Implementation Phase 1

- GOAL-001: Establish the package skeleton, tooling, exception contract, and foundational value
  types that every later phase uses.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-001 | Create `composer.json`: name `php-db/phpdb-parser`, description "SQL:2023 parser and platform compilation layer for php-db", license BSD-3-Clause, PHP `~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0`, PSR-4 `PhpDb\\Parser\\` -> `src/`, autoload-dev `PhpDbTest\\Parser\\` -> `test/unit/`, require-dev `phpunit/phpunit`, `infection/infection`, `php-db/phpdb-qa-tools`, and scripts `check`, `cs-check`, `cs-fix`, `static-analysis`, `test`, `test-coverage`, `mutation-test`. | | |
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
| TASK-010 | Create `src/Expression.php` and `src/Literal.php` as the raw-SQL nodes with private constructors and static factories restricted to `src/TrustedSql.php` (`TrustedSql::expression(string $sql): Expression`, `TrustedSql::literal(string $sql): Literal`). Mark both `@internal` for construction and add the Mago guard rule forbidding `new Expression`, `new Literal`, and `TrustedSql` outside `src/TrustedSql.php`, `src/StatementParser.php`, `src/ExpressionParser.php`, and `src/Compat/`. | | |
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
| TASK-024 | Create `src/Platform/PlatformInterface.php` with `getName(): string`, `getCapabilities(): Capabilities`, and `compile(SqlInterface $sqlObject): CompiledStatement`. Create `src/Platform/PlatformDecoratorInterface.php` extending `PlatformInterface` with `setDecoratedPlatform(PlatformInterface $platform): void`. | | |
| TASK-025 | Create `src/Platform/AbstractPlatform.php`. Its `compile()` creates `CompileContext`, dispatches by node class with `match` to one protected `process*` method per node type, emits standard SQL:2023 text, collects parameters through `CompileContext::addParameter()`, and returns `CompiledStatement`. It exposes no value-quoting method. | | |
| TASK-026 | Create concrete `src/Platform/Platform.php` extending `AbstractPlatform` with `getName(): string` returning `SQL2023`, plus `src/Platform/RewritePlatform.php` and `src/Platform/AstRewriterInterface.php` for ordered AST-to-AST rewrites that delegate to the inner platform. | | |
| TASK-027 | Create `src/Platform/GuardPlatform.php`. Before delegating, walk the AST and throw `UnsupportedFeatureException` for nodes whose `SqlFeature` is not in `getCapabilities()`, and `InvalidArgumentException::forInvalidPlacement()` for `Argument\Value` in identifier or keyword positions. | | |
| TASK-028 | Add `test/unit/Platform/AbstractPlatformTest.php`, `test/unit/Platform/PlatformDecoratorTest.php`, and `test/unit/Platform/GuardPlatformTest.php` covering dispatch, parameter ordering, placeholder count assertion, decorator delegation, capability rejection, and invalid placement rejection. | | |

### Implementation Phase 6

- GOAL-006: Provide the first three driver platforms and their capability profiles in the driver
  packages.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-029 | In `phpdb-mysql`, create `src/Sql/Platform.php` extending `PhpDb\Parser\Platform\AbstractPlatform` with backtick identifier quoting, `?` placeholders, MySQL type spellings, and MySQL function names. Create `src/Sql/Capabilities.php` keyed by `ServerVersion`, `src/Sql/Rewriter/FetchFirstToLimit.php`, `src/Sql/Rewriter/OffsetWithoutLimit.php`, `src/Sql/ParameterTypeMap.php`, and `src/Container/SqlPlatformFactory.php`; register the `PhpDb\Parser\Platform\PlatformInterface::class` alias in `ConfigProvider`. | | |
| TASK-030 | In `phpdb-pgsql`, create `src/Sql/Platform.php` with double-quote identifier quoting, `?` placeholders, PostgreSQL type spellings, and PostgreSQL function names; `src/Sql/Capabilities.php` keyed by version with `NULLS NOT DISTINCT` from 15, `ANY_VALUE` and underscore literals from 16; and the container factory and `ConfigProvider` alias. | | |
| TASK-031 | In `phpdb-sqlite`, create `src/Sql/Platform.php` with double-quote identifier quoting, `?` placeholders, SQLite type affinity mapping, and SQLite function names; `src/Sql/Capabilities.php` reflecting the SQLite column of the research matrix; and the container factory and `ConfigProvider` alias. | | |
| TASK-032 | Add per-driver unit tests in each driver package under `test/unit/Sql/PlatformTest.php`, `test/unit/Sql/CapabilitiesTest.php`, and `test/unit/Sql/RewriterTest.php`. Add a shared data provider in phpdb-parser `test/unit/Platform/CapabilityMatrixTest.php` asserting the Feature x Platform expectations from the research matrix. | | |

### Implementation Phase 7

- GOAL-007: Implement the optional compatibility bridge for current PhpDb SQL objects.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-033 | Create `src/Compat/LegacyBridge.php` with `statement(object $legacy): SqlInterface`, mapping `PhpDb\Sql\Select`, `Insert`, `Update`, `Delete`, and `Combine`, the `Predicate\*` classes listed in the architecture document, and `Argument\Value`, `Argument\Values`, `Argument\Identifier`, `Argument\Literals` onto the new nodes. Unknown `ExpressionInterface` implementations throw `InvalidArgumentException`. | | |
| TASK-034 | In `LegacyBridge`, convert `PhpDb\Sql\Expression` and `Predicate\Expression` format strings plus values by passing the format string through `ExpressionParser` and binding each placeholder to `Argument\Value`; a placeholder count mismatch throws `InvalidArgumentException::forPlaceholderCountMismatch()`. Convert `PhpDb\Sql\Literal` and `Predicate\Literal` through `ExpressionParser` by default and reject unparseable text. Provide `allowUnparsedLiterals()` as the only opt-in to a raw `Literal` node. | | |
| TASK-035 | Add `test/unit/Compat/LegacyBridgeTest.php` using legacy objects from `php-db/phpdb` 0.6.x as `require-dev`. Cover every mapped class, placeholder binding, mismatch rejection, literal parse-or-reject, and the explicit raw opt-in. Add `php-db/phpdb` to `suggest` with a note that it is only needed when the bridge is used. | | |

### Implementation Phase 8

- GOAL-008: Prove the security invariant across the full surface and prepare the first tagged
  release.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-036 | Create `test/security/InjectionPayloadCorpusTest.php` and `test/security/InjectionPayloadCorpus.php`. Payloads include single and double quotes, backslash, null byte, line comment, block comment, semicolon, UNION SELECT fragment, and closing parentheses. For every builder value position and every platform, assert the emitted SQL string is byte-identical regardless of payload and the payload appears only in `CompiledStatement::getParameterContainer()`. | | |
| TASK-037 | Create `test/security/IdentifierQuotingTest.php` feeding adversarial identifier names to each platform and asserting quote-character doubling and no structural change. Create `test/security/PlaceholderInvariantTest.php` asserting every emitted placeholder has exactly one parameter and no compiled statement exposes a value-rendering API. | | |
| TASK-038 | Add Mago guard rules: forbid `Expression`, `Literal`, and `TrustedSql` construction outside the allowlisted files; forbid `string` interpolation or concatenation in constructors of SQL-bearing nodes and in `AbstractPlatform` protected `process*` methods. Verify `mago guard` fails on a fixture that violates each rule. | | |
| TASK-039 | Run full verification: `composer check` on PHP 8.3, 8.4, and 8.5; PHPUnit unit and security suites; Infection mutation run on `src/`; confirm no `quoteValue` or `quoteTrustedValue` exists in `src/`. | | |
| TASK-040 | Finalize `README.md` with install, parser, platform compilation, driver integration, and legacy bridge examples. Tag `0.1.0-alpha.1` on branch `0.1.x` in the private repository. | | |

## 3. Alternatives

- **ALT-001**: Refactor `phpdb-sql92` into `phpdb-sql2023` with a parser. Rejected because
  `phpdb-sql92` is a small conformance platform and belongs to the 0.6.x line; the new layer is
  greenfield and must not carry old concepts. `phpdb-sql92` is left untouched.
- **ALT-002**: Reuse `PhpDb\Sql\*` builders as the AST. Rejected because they are mutable,
  interleave rendering with state, cannot represent SQL:2023 constructs, and their namespace
  cannot coexist with legacy classes needed by the compatibility bridge.
- **ALT-003**: Put the new parser in `PhpDb\Sql\`. Rejected per CON-001: fully qualified name
  collision with the legacy classes the bridge must accept.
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
- **DEP-005**: `php-db/phpdb` 0.6.x as an optional development-only dependency for the
  compatibility bridge tests in Phase 7.
- **DEP-006**: The capability research matrix recorded in `docs/architecture.md` for Phase 6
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
- **FILE-009**: `src/Compat/LegacyBridge.php`.
- **FILE-010**: Driver package files in `phpdb-mysql/src/Sql/Platform.php`,
  `phpdb-mysql/src/Sql/Capabilities.php`, `phpdb-mysql/src/Sql/Rewriter/FetchFirstToLimit.php`,
  `phpdb-mysql/src/Sql/Rewriter/OffsetWithoutLimit.php`, `phpdb-mysql/src/Sql/ParameterTypeMap.php`,
  `phpdb-mysql/src/Container/SqlPlatformFactory.php`, and the matching files in `phpdb-pgsql` and
  `phpdb-sqlite`.
- **FILE-011**: `test/unit/**`, `test/security/**`, and per-driver `test/unit/Sql/**`.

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
- **TEST-009**: Legacy bridge tests for every mapped legacy class, placeholder binding, parse or
  reject behavior, and the explicit raw opt-in.
- **TEST-010**: Injection payload corpus test across every builder value position and platform.
- **TEST-011**: Adversarial identifier quoting tests and placeholder-count invariant tests.
- **TEST-012**: Mago guard fixture tests proving forbidden raw-node construction and SQL
  interpolation fail static analysis.
- **TEST-013**: Infection mutation run and coverage check in continuous integration.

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
- **RISK-005**: Namespace migration friction when old and new packages coexist. Mitigation:
  `PhpDb\Parser\` root, compatibility bridge, and no runtime dependency on old phpdb.
- **RISK-006**: A rewriter duplicates a node and changes parameter count. Mitigation: parameters
  are collected during emission and the emitter asserts placeholder count equals parameter count.
- **ASSUMPTION-001**: The php-db 2.x core removes the old `PhpDb\Sql\*` builder and its adapters
  execute only prepared statements built from `CompiledStatement`.
- **ASSUMPTION-002**: Driver packages can depend on `php-db/phpdb-parser` and register their
  platform through `ConfigProvider`.
- **ASSUMPTION-003**: PHP 8.3 is the minimum supported version for the 2.x/3.x line.

## 8. Related Specifications / Further Reading

- [Architecture draft](../docs/architecture.md)
- [ISO/IEC 9075:2023 SQL standard overview](https://en.wikipedia.org/wiki/SQL:2023)
- [PostgreSQL SQL conformance appendix](https://www.postgresql.org/docs/current/features-sql-standard.html)
- [PostgreSQL unsupported SQL features appendix](https://www.postgresql.org/docs/current/unsupported-features-sql-standard.html)
