# Type Foundation Architecture

## 1. Purpose and scope

This repository explores the SQL type, value, literal, argument, and schema identity foundation
for `php-db` 2.0. It is no longer a parser or platform compilation prototype.

The retained foundation answers four questions before any SQL text is produced:

- What SQL type is being described?
- What runtime value or trusted literal is being represented?
- How is an identifier, placeholder, or schema-aware table name represented?
- What schema, prefix, and separator rules apply to a table identifier?

The parser, statement and clause model, query builder, predicate model, platform compiler, and
driver execution layer were removed on 2026-12-27. Their responsibilities belong to the drivers,
database servers, or a later design built on this foundation.

## 2. Namespace and layout

| Namespace | Responsibility |
|---|---|
| `PhpDb\Sql\Type\*` | SQL type identities and descriptors and `IntervalQualifier` |
| `PhpDb\Sql\Ddl\Column\*` | Complete SQL column types carrying declaration attributes |
| `PhpDb\Sql\Value\*` | Typed value representations carrying type identity and payload |
| `PhpDb\Sql\Argument\*` | Trusted literals, identifiers, qualified identifiers, and placeholders |
| `PhpDb\Sql\Literal\*` | Typed literal representation built from a typed value |
| `PhpDb\Sql\TableIdentifier`, `TableIdentifierInterface` | Schema-aware table name value object and contract |
| `PhpDb\SchemaInterface`, `PhpDb\SchemaFactory` | Schema enum marker and schema-aware table identifier factory |
| `PhpDb\Sql\TypeInterface`, `ValueInterface` | Root contracts for SQL types and typed values |
| `PhpDb\Sql\SqlInterface`, `ExpressionInterface` | Retained marker contracts used by the foundation nodes |
| `PhpDb\Sql\Polyfill` | Global `\SortDirection` polyfill for PHP 8.4.1 and 8.5 |

The root namespace `PhpDb\Sql\` is preserved so the foundation can move into `php-db/phpdb` 2.0
without renaming classes.

## 3. Type model

`PhpDb\Sql\TypeInterface` is the single contract for a SQL data type descriptor. A descriptor
carries the type name and its declaration attributes, such as length, precision, scale, character
set, time zone, or interval qualifier. It is dialect-neutral; a platform or driver renders the
type spelling for its target.

Core descriptors currently carry the 13 retained SQL-92 base types:

`Character`, `Varchar`, `Numeric`, `Decimal`, `Integer`, `SmallInteger`, `Floating`, `Real`,
`DoublePrecision`, `Date`, `Time`, `Timestamp`, and `Interval`.

`BIT` and `BIT VARYING` were SQL-92 and SQL:1999 types, dropped by SQL:2003. They are not in the
SQL:2023 predefined type list and have been removed from the core.

Later-edition and vendor types belong to driver packages as subclasses of the type contracts.
Core does not add one class per vendor type name.

Type classes are non-final and not readonly. Constrained attributes are `public protected(set)`
properties with validation directly in the `set` hook. A driver subclass may override a hooked
property to apply its complete vendor validation. There are no per-type validation helper
methods.

Shared attribute contracts are property-based and minimal. `Type\*` descriptors declare only
`TypeInterface` and carry no declaration attributes. Attributes live on the concrete
`Ddl\Column\*` type, which opts in only to the contracts it can express:

- `LengthInterface` declares `public ?int $length { get; }`. Implemented by
  `Ddl\Column\Character` and `Ddl\Column\Varchar`; future binary column types will implement it.
- `PrecisionInterface` declares `public ?int $precision { get; }`. Implemented by
  `Ddl\Column\Numeric`, `Ddl\Column\Decimal`, `Ddl\Column\Floating`, `Ddl\Column\Time`, and
  `Ddl\Column\Timestamp`.
- `ScaleInterface` declares `public ?int $scale { get; }`. Implemented by `Ddl\Column\Numeric`
  and `Ddl\Column\Decimal` only.
- `CharacterSetInterface` declares `public ?string $characterSet { get; }`. Implemented by
  `Ddl\Column\Character` and `Ddl\Column\Varchar`.
- `CollationInterface` declares `public ?string $collation { get; }`. Implemented by
  `Ddl\Column\Varchar`.
- `Value\*` classes never implement these declaration attribute contracts.

`Numeric` and `Decimal` use `$precision` for the exact numeric digits parameter. `Interval`
leading and fractional precision remain concrete properties on `Interval` because that family has
two distinct precision values.

`Ddl\Column` types own the declaration attributes for each family:
`Character` (length, character set), `Numeric` and `Decimal` (precision, scale), `Floating`,
`Time`, and `Timestamp` (precision, with time zone attributes), `Interval` (qualifier, leading and
fractional precision), and `Varchar` (length, character set, collation).

`Type\Varchar` supplies the `VARCHAR` keyword identity and leaves the alias null because no core
consumer emits or accepts the alternate `CHARACTER VARYING` spelling. It implements only
`TypeInterface`. `Ddl\Column\Varchar` is the complete column type and implements `KeywordInterface`
plus the required positive `$length`, optional `$characterSet`, and `$collation`; its `__toString()`
renders the complete declaration, including those clauses. `Value\Varchar` carries the same keyword
identity and only its string payload, implementing `KeywordInterface` and `ValueInterface` without
declaration attributes.

`IntervalQualifier` describes the standard interval qualifier and validates which precision and
fractional precision attributes are allowed.

## 4. Value model

`PhpDb\Sql\ValueInterface` extends `TypeInterface` and declares
`public string|bool|null $value { get; }`.

A concrete `PhpDb\Sql\Value\*` class carries only its SQL type identity and its payload. It
implements only the contracts that apply to every value in that role; declaration attributes such
as length, precision, scale, character set, time zone, qualifier, and collation belong to the
matching `Ddl\Column\*` type. `Value\Varchar` exposes the `VARCHAR` keyword and a string `$value`,
but no length or collation; the other value classes likewise carry only `$value`.

Concrete payload properties are `public protected(set)` and may declare a set hook. Driver value
subclasses can override the hook to validate their payload. The value classes are non-final so
driver packages can add vendor values without inventing a second type vocabulary.

## 5. Argument model

All argument nodes live in `PhpDb\Sql\Argument`.

| Node | Contract |
|---|---|
| `Literal` | A trusted non-parameter literal with closed factories for `int`, `bool`, `null`, or validated numeric text. |
| `Identifier` | One SQL identifier name. The name is quoted whole and is never split or parsed. |
| `QualifiedIdentifier` | Two or three explicit `Identifier` parts. Dotted strings are never split. |
| `Placeholder` | A positional or named parameter marker that carries no value. |

Runtime values are not an argument node. A runtime value is a typed `PhpDb\Sql\Value\*` object
implementing `ValueInterface`. There is no untyped `Argument\Value` wrapper carrying an arbitrary
payload and an optional `TypeInterface` descriptor, because that would let a driver bypass the
typed value model. Driver binding receives the typed value object, reads its type identity and
payload directly, and normalizes the payload for the native driver API.

`Argument\Literal` deliberately has no runtime string factory. Its `fromValidatedNumeric()`
factory accepts signed digits with an optional fractional part and follows the SQL:2023 `T662`
underscore rule: underscores are allowed between digits, but not at the start or end of a digit
group, not consecutive, and not adjacent to the decimal point. The pattern is anchored with
`\z` so trailing newlines are rejected.

Identifiers are explicit objects. A plain string supplied to a builder or adapter for an
identifying position represents one identifier name; dotted or qualified names require
`QualifiedIdentifier` or `TableIdentifier`.

## 6. Literal model

`PhpDb\Sql\Literal\TypedLiteral` implements `Literal\LiteralInterface` and wraps a
`TypeInterface&ValueInterface` representation or null. The typed representation is both the
literal's type descriptor and its decoded payload.

`Literal\LiteralInterface::fromSql()` is the trusted construction point for literals authored from
trusted SQL text. Runtime values must use typed `Value\*` objects; there is no public runtime
string factory for literal SQL.

The relationship between `Argument\Literal` and `Literal\TypedLiteral` is an open design task in
the type exploration plan: both represent trusted literals, and the final boundary between
builder literals and typed literal representations must be settled before migration.

## 7. Schema and table identity

`PhpDb\SchemaInterface` marks string-backed enums whose case values are unprefixed table names.
The optional `NAME` constant is the schema identifier shared by the enum; an empty string means
the connection default schema.

`PhpDb\Sql\TableIdentifierInterface` declares the schema-aware table identity contract:
`getTable()`, `getUnprefixedTable()`, `getSchema()`, `getPrefix()`, `getSeparator()`, and
`getTableAndSchema()`. `PhpDb\Sql\TableIdentifier` is the implementation produced by
`PhpDb\SchemaFactory`.

`SchemaFactory` resolves configuration with explicit precedence:

- prefix: call-time value, `prefixes[$table]`, config `prefix`
- schema: call-time value, `schemas[$table]`, config `schema`, enum `NAME`
- separator: call-time value, config `separator`, `TableIdentifierInterface::SEPARATOR`

`backup()` uses `backup_prefix` and `backup_schema` with the same call-time and per-table
overrides. Configuration rejects unknown keys, empty scalar values, non-string map keys or
values, and invalid map shapes.

`TableIdentifier` never splits dotted strings. Schema and table parts remain explicit.

## 8. Safety invariants

- Runtime values are typed `Value\*` objects and are never rendered into SQL text by the
  foundation.
- A runtime value carries its type identity through `TypeInterface`; there is no separate
  descriptor field and no untyped value carrier. Declaration attributes such as column length or
  collation are not attached to runtime values.
- `Argument\Literal` is closed and validated. There is no generic string-to-SQL literal factory.
- Literal numeric validation rejects non-numeric text, exponents, leading or trailing dots,
  whitespace, commas, hex, and invalid underscore placement.
- Identifiers and qualified identifiers are objects. Strings are not parsed into identifier
  parts.
- Schema and table prefix rules have one owner, `SchemaFactory`.
- The repository contains no parser, query builder, platform compiler, or driver execution code.

## 9. Integration path into php-db 2.0

The foundation is intended to move into `php-db/phpdb` on the 2.0 line. The integration sequence
is:

1. Move the foundation classes, tests, and `Polyfill\SortDirection` autoload entry into `phpdb`.
2. Replace the old SQL argument model and parameter container with typed `Value\*` objects,
   `Argument\*` nodes, and a thin ordered parameter collection at the driver boundary.
3. Add driver binding contracts for typed `Value\*` objects that read the type attributes from
   the value object itself, and adapt `Argument\Placeholder` to each driver's native placeholder
   style.
4. Replace `quoteValue`-style platform APIs with parameter binding and platform identifier
   quoting for `Argument\Identifier` and `TableIdentifier`.
5. Migrate gateways and metadata to `SchemaFactory` and `TableIdentifierInterface`.
6. Use `TypeInterface` descriptors in future DDL columns instead of per-type column classes.
7. Rebuild statement construction only after the foundation and driver binding contracts are
   stable.

## 10. Validation

`composer check` runs formatting, lint, static analysis, and the unit test suite.

Current unit coverage includes:

- argument identifiers, qualified identifiers, placeholders, and literals
- literal normalization, including SQL:2023 underscore grouping and invalid positions
- typed literal representation
- type vocabulary and interval qualifier validation
- value hooks and driver-style subclasses
- table identifiers and schema factory resolution and validation
- the `SortDirection` polyfill

## 11. Research documents

SQL standard support research is retained as reference material:

- [SQL:2023 baseline and platform support](sql-2023-baseline.md)
- Platform snapshots: [MySQL](platforms/mysql.md), [MariaDB](platforms/mariadb.md),
  [PostgreSQL](platforms/postgresql.md), and [SQLite](platforms/sqlite.md)

These documents describe the earlier SQL:2023 parser and platform research. They are not the
implementation scope of this repository.
