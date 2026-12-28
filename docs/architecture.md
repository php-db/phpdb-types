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
| `PhpDb\Sql\Type\*` | SQL type descriptors and `IntervalQualifier` |
| `PhpDb\Sql\Value\*` | Typed value representations that extend matching type descriptors |
| `PhpDb\Sql\Argument\*` | Runtime values, trusted literals, identifiers, qualified identifiers, and placeholders |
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

Core descriptors cover the 15 SQL-92 base types:

`Character`, `Varchar`, `Bit`, `BitVarying`, `Numeric`, `Decimal`, `Integer`, `SmallInteger`,
`Floating`, `Real`, `DoublePrecision`, `Date`, `Time`, `Timestamp`, and `Interval`.

Later-edition and vendor types belong to driver packages as subclasses of the type contracts.
Core does not add one class per vendor type name.

Type classes are non-final and not readonly. Constrained attributes are `public protected(set)`
properties with validation directly in the `set` hook. A driver subclass may override a hooked
property to apply its complete vendor validation. There are no per-type validation helper
methods.

`IntervalQualifier` describes the standard interval qualifier and validates which precision and
fractional precision attributes are allowed.

## 4. Value model

`PhpDb\Sql\ValueInterface` supplies one method, `getValue(): string|bool|null`.

A concrete `PhpDb\Sql\Value\*` class extends the matching `Type\*` descriptor and implements
`ValueInterface`. It is therefore simultaneously:

- a SQL type descriptor, through inherited `TypeInterface`
- a typed payload, through `ValueInterface`

The payload is stored in a hooked `value` property with validation in the set hook. Driver value
subclasses can override the hook and use inherited type attributes for payload validation.

The value classes are non-final so driver packages can add vendor values without inventing a
second type vocabulary.

## 5. Argument model

All argument nodes live in `PhpDb\Sql\Argument`.

| Node | Contract |
|---|---|
| `Value` | A bound runtime value with an optional `TypeInterface` descriptor. This is the only path for runtime values. |
| `Literal` | A trusted non-parameter literal with closed factories for `int`, `bool`, `null`, or validated numeric text. |
| `Identifier` | One SQL identifier name. The name is quoted whole and is never split or parsed. |
| `QualifiedIdentifier` | Two or three explicit `Identifier` parts. Dotted strings are never split. |
| `Placeholder` | A positional or named parameter marker that carries no value. |

`Argument\Value` accepts any PHP value and an optional `TypeInterface` descriptor instance, never
a class-string. Driver binding reads the descriptor directly and normalizes the PHP value for the
native driver API.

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
trusted SQL text. Runtime values must use `Argument\Value`; there is no public runtime string
factory for literal SQL.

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

- Runtime values are represented by `Argument\Value` and are never rendered into SQL text by the
  foundation.
- Type descriptors travel with values as `TypeInterface` instances.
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
2. Replace the old SQL argument model and parameter container with `Argument\*` objects and a
   thin ordered parameter collection at the driver boundary.
3. Add driver binding contracts for `Argument\Value` that preserve `TypeInterface`, and adapt
   `Argument\Placeholder` to each driver's native placeholder style.
4. Replace `quoteValue`-style platform APIs with parameter binding and platform identifier
   quoting for `Argument\Identifier` and `TableIdentifier`.
5. Migrate gateways and metadata to `SchemaFactory` and `TableIdentifierInterface`.
6. Use `TypeInterface` descriptors in future DDL columns instead of per-type column classes.
7. Rebuild statement construction only after the foundation and driver binding contracts are
   stable.

## 10. Validation

`composer check` runs formatting, lint, static analysis, and the unit test suite.

Current unit coverage includes:

- argument identifiers, qualified identifiers, placeholders, values, and literals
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
