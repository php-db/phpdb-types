# phpdb-parser Architecture

Status: Draft for discussion
Date: 2026-12-26
Applies to: php-db 2.x and 3.x

## 1. Purpose and boundaries

`phpdb-parser` is the SQL layer for the php-db 2.x/3.x line. It is greenfield: nothing from the
0.6.x `PhpDb\Sql\*` builder, the `PhpDb\Sql\Platform\*` decorators, or `phpdb-sql92` is carried
forward.

The package owns:

- the lexer, parser, and AST for the supported SQL:2023 subset
- immutable AST nodes and the fluent construction API that produces them
- `PlatformInterface`, the compilation strategy implemented by each driver package
- `AbstractPlatform`, the standard SQL:2023 renderer shared by all platforms
- `CompiledStatement`, the SQL text and parameter container produced by compilation
- the capability model keyed by SQL feature ids
- an optional compatibility bridge for legacy `PhpDb\Sql\*` objects

The package does not own adapters, drivers, connections, result sets, table gateways, or row
gateways. Those keep their historical names in the new core and consume `CompiledStatement`.

## 2. Namespace and naming

The root namespace is `PhpDb\Parser\`.

`PhpDb\Sql\` must not be reclaimed for the new AST even though it is the historical home of SQL
objects. The compatibility bridge has to accept the current `PhpDb\Sql\Expression`,
`PhpDb\Sql\Literal`, and `PhpDb\Sql\Predicate\*` objects, and PHP cannot load two classes with the
same fully qualified name. A new `PhpDb\Sql\Select` and the legacy `PhpDb\Sql\Select` cannot
coexist, and composer would have two PSR-4 prefixes for the same namespace. Keeping the new root
at `PhpDb\Parser\` allows old and new objects in one process during migration.

Historical names are retained below the root.

| Concept | New fully qualified name | Historical parallel |
|---|---|---|
| Statements | `PhpDb\Parser\Select`, `Insert`, `Update`, `Delete`, `Combine` | `PhpDb\Sql\Select`, ... |
| Predicates | `PhpDb\Parser\Predicate\Operator`, `In`, `Between`, `Like`, `IsNull`, ... | `PhpDb\Sql\Predicate\*` |
| Identifiers | `PhpDb\Parser\Argument\Identifier`, `PhpDb\Parser\TableIdentifier` | `PhpDb\Sql\Argument\Identifier`, `PhpDb\Sql\TableIdentifier` |
| Bound parameters | `PhpDb\Parser\Argument\Value` | `PhpDb\Sql\Argument\Value` |
| Typed non-parameter literals | `PhpDb\Parser\Argument\Literal` | `PhpDb\Sql\Argument\Literal` |
| Raw SQL | `PhpDb\Parser\Expression`, `PhpDb\Parser\Literal` | `PhpDb\Sql\Expression`, `PhpDb\Sql\Literal` |
| DDL | `PhpDb\Parser\Ddl\CreateTable`, `AlterTable`, `DropTable`, `Column\*`, `Constraint\*` | `PhpDb\Sql\Ddl\*` |
| Platform strategy | `PhpDb\Parser\Platform\PlatformInterface` | `PhpDb\Sql\Platform\Platform` |
| Base platform | `PhpDb\Parser\Platform\AbstractPlatform` | `PhpDb\Sql\Platform\AbstractPlatform` |
| Platform decorator | `PhpDb\Parser\Platform\PlatformDecoratorInterface` | `PhpDb\Sql\Platform\PlatformDecoratorInterface` |
| Compiled output | `PhpDb\Parser\CompiledStatement` | `PhpDb\Sql\SqlInterface::getSqlString()` result split into SQL and parameters |
| Driver platform | `PhpDb\Mysql\Sql\Platform`, `PhpDb\Pgsql\Sql\Platform`, `PhpDb\Sqlite\Sql\Platform` | same class names in the driver packages |
| Parser entry points | `PhpDb\Parser\StatementParser`, `PhpDb\Parser\ExpressionParser`, `PhpDb\Parser\Lexer` | none |

`CompiledStatement` is deliberately not `PreparedStatement`. A prepared statement in PhpDb is the
driver-level object (`PhpDb\Adapter\Driver\StatementInterface`, `PhpDb\Adapter\Driver\Pdo\Statement`)
that wraps a server-side `PDOStatement` or `mysqli_stmt`. A compiled statement is pure data: SQL
text with placeholders plus parameters, not yet sent to a server.

## 3. Injection invariant

The design target is that SQL injection is structurally impossible through the builder and
compiler, not merely discouraged by convention.

- **SEC-001:** No public or protected API accepts a PHP value and returns SQL text. There is no
  replacement for `quoteValue()` or `quoteTrustedValue()` on the parser or platform classes.
- **SEC-002:** Every runtime value is a `PhpDb\Parser\Argument\Value` node. The emitter writes a
  placeholder for the node and appends the value to the parameter buffer. Values appear only in
  `CompiledStatement::getParameterContainer()`.
- **SEC-003:** Direct value rendering is limited to closed typed nodes in
  `PhpDb\Parser\Argument\Literal`: `int`, `bool`, `null`, and numeric literals the parser created
  from a validated numeric token. There is no string literal factory. Strings are parameters.
- **SEC-004:** Identifiers are objects. `Argument\Identifier` holds one unquoted name and the
  platform quotes it by doubling the quote character. Qualified names are built explicitly from
  parts, never by splitting a runtime string. Keyword positions (join type, order direction, nulls
  ordering, set operator) are backed enums.
- **SEC-005:** Raw SQL exists only as `PhpDb\Parser\Expression` and `PhpDb\Parser\Literal`. They
  are constructible only by the parser, the compatibility bridge, and an explicit trusted factory
  (`PhpDb\Parser\TrustedSql::expression()`, `TrustedSql::literal()`). A Mago guard rule forbids
  construction outside those namespaces.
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
Legacy PhpDb\Sql\*  -> LegacyBridge -> AST --------------+
```

```php
namespace PhpDb\Parser\Platform;

use PhpDb\Parser\CompiledStatement;
use PhpDb\Parser\SqlInterface;

interface PlatformInterface
{
    public function getName(): string;

    public function getCapabilities(): Capabilities;

    public function compile(SqlInterface $sqlObject): CompiledStatement;
}

interface PlatformDecoratorInterface extends PlatformInterface
{
    public function setDecoratedPlatform(PlatformInterface $platform): void;
}
```

```php
namespace PhpDb\Parser;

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

`PlatformDecoratorInterface` is a true decorator: it wraps another `PlatformInterface`, delegates
`getName()`, `getCapabilities()`, and `compile()`, and applies one concern. It does not extend
`Select` or any statement class the way the 0.6.x decorators did.

Two decorators ship with the parser:

- `PhpDb\Parser\Platform\RewritePlatform`: runs an ordered list of AST-to-AST rewriters, then
  delegates to the inner platform.
- `PhpDb\Parser\Platform\GuardPlatform`: validates the rewritten AST against the capability set
  and placement rules, then delegates.

`AbstractPlatform` is the standard SQL:2023 renderer. It has one protected `process*` method per
node type, writes placeholders through a `CompileContext`, and has no value-quoting method. A
driver platform subclasses it and overrides only token-level differences: identifier quoting,
placeholder token, operator spelling, function names, type names.

```php
namespace PhpDb\Mysql\Sql;

use PhpDb\Parser\Platform\AbstractPlatform;
use PhpDb\Parser\Platform\GuardPlatform;
use PhpDb\Parser\Platform\RewritePlatform;
use PhpDb\Parser\Platform\ServerVersion;
use PhpDb\Parser\CompiledStatement;
use PhpDb\Parser\SqlInterface;

final class Platform extends AbstractPlatform
{
    public function __construct(private readonly ServerVersion $version) {}

    public function getName(): string
    {
        return 'MySQL';
    }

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

Each driver package (`phpdb-mysql`, `phpdb-pgsql`, `phpdb-sqlite`) supplies:

1. `src/Sql/Platform.php`: extends `PhpDb\Parser\Platform\AbstractPlatform`, implements the
   driver emitter overrides and composes the decorator chain.
2. `src/Sql/Capabilities.php`: `forVersion(ServerVersion)` returning the supported `SqlFeature` set.
3. `src/Sql/Platform/` (or `src/Sql/Rewriter/`): AST rewriters for that driver, for example
   `FetchFirstToLimit`, `OffsetWithoutLimit`, boolean literal handling, type normalisation.
4. `src/Sql/ParameterTypeMap.php`: maps parser parameter types to driver bind types.
5. `src/Container/SqlPlatformFactory.php`: builds the platform from driver configuration and the
   detected or configured server version.
6. A `ConfigProvider` alias from `PhpDb\Parser\Platform\PlatformInterface::class` to the driver
   platform service.

Driver packages do not define value-quoting methods for the parser path and do not touch raw SQL
nodes.

## 7. Parser scope for version 1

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

## 8. Legacy compatibility bridge

`PhpDb\Parser\Compat\LegacyBridge` converts current `PhpDb\Sql\*` objects into new AST nodes.

| Legacy input | AST result |
|---|---|
| `Predicate\Operator`, `In`, `NotIn`, `Between`, `Like`, `IsNull`, `IsNotNull` | matching `PhpDb\Parser\Predicate\*` node; operands become `Argument\Value` |
| `Predicate\Expression`, `Sql\Expression` with a format string and values | format string parsed by `ExpressionParser`; each placeholder becomes `Argument\Value` bound to its value; placeholder count mismatch throws |
| `Sql\Literal`, `Predicate\Literal` | parsed by `ExpressionParser` by default; unparseable text is rejected |
| `Argument\Value`, `Argument\Values`, `Argument\Identifier`, `Argument\Literals` | matching new argument node |
| any other `ExpressionInterface` implementation | rejected with a clear exception, no raw fallback |

Raw passthrough for an unparseable `Literal` requires the explicit `LegacyBridge::allowUnparsedLiterals()`
opt-in, which marks the caller as leaving the invariant. The bridge lives in the parser package but
depends on legacy classes only at call time, so `php-db/phpdb` 0.6.x stays a dev/suggest dependency.

## 9. Verification and enforcement

- `test/security/InjectionPayloadCorpusTest.php` runs a payload corpus (quotes, backslashes, null
  bytes, comment markers, stacked-statement fragments) through every builder value position and
  every platform: emitted SQL must be byte-identical regardless of payload, and the payload must
  appear only in `CompiledStatement::getParameterContainer()`.
- Identifier tests feed adversarial names and assert quote doubling by each platform.
- Placeholder-count assertions run for every compiled statement.
- Parser and lexer tests assert source spans on errors, round-trip parsed statements, and fuzz
  malformed input for crashes and hangs.
- Mago guard rules forbid `Expression`/`Literal`/`TrustedSql` construction outside the parser,
  bridge, and explicit factory, and forbid interpolating values into SQL-bearing constructors.
