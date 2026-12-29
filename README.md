# phpdb-types

Public R&D repository for exploring the `php-db` SQL type, value, literal, argument, and schema
identity foundation.

**Status:** active type exploration. The repository was repurposed from the earlier SQL:2023
parser, AST, and platform compilation prototype. The parser, statement and clause model, query
builder, platform compiler, driver execution layer, and their interfaces were removed on
2026-12-27. The retained code is the foundation that will be carried into `php-db/phpdb` 2.0.

## Purpose

Explore and stabilize the reusable primitives that `php-db` 2.0 and the driver packages need
before statement construction is redesigned:

- SQL type descriptors and typed value representations
- typed runtime values, trusted literals, identifiers, qualified identifiers, and placeholders
- schema-aware table identity and schema configuration
- the `SortDirection` compatibility polyfill

The goal is a safe boundary with the drivers: drivers bind typed `Value\*` objects that already
carry their own type descriptor, quote `Argument\Identifier` and `TableIdentifier` objects, and
never receive runtime values interpolated into SQL text.

## Scope

Retained source:

- `src/Argument`: `Identifier`, `QualifiedIdentifier`, `Placeholder`, `Literal`, and
  `LiteralInterface`
- `src/Literal`: `LiteralInterface` and `TypedLiteral`
- `src/Type`: the 13 retained SQL-92 base type identities and `IntervalQualifier`
- `src/Ddl/Column`: concrete column types that carry declaration attributes
- `src/Value`: typed value representations matching the base types
- `src/TableIdentifier.php`, `src/TableIdentifierInterface.php`, `src/SchemaFactory.php`,
  `src/SchemaInterface.php`
- `src/TypeInterface.php`, `src/ValueInterface.php`, `src/ExpressionInterface.php`,
  `src/SqlInterface.php`
- `src/Polyfill/SortDirection.php`
- minimal supporting exception contracts in `src/Exception`

Not in scope for this repository:

- lexer, parser, or SQL text input
- statement, clause, predicate, or expression AST models
- query builders or fluent statement APIs
- platform compilers, SQL dialect emission, or capability profiles
- driver execution, prepared statements, parameter containers, result handling, or gateways

## SQL standard research

The SQL standard support research is retained as reference material, not as the implementation
scope of this repository:

- [SQL:2023 baseline and platform support](docs/sql-2023-baseline.md)
- Platform snapshots: [MySQL](docs/platforms/mysql.md),
  [MariaDB](docs/platforms/mariadb.md), [PostgreSQL](docs/platforms/postgresql.md), and
  [SQLite](docs/platforms/sqlite.md)

## Documents

- [Type foundation architecture](docs/architecture.md): the retained model, invariants, and
  integration path into `php-db`.
- [Type exploration plan](plan/architecture-type-exploration-1.md): phased tasks for stabilizing
  and migrating the foundation.
- [SQL:2023 type representation canonical list](plan/sql-type-representation-canonical-list.md):
  the standard predefined types and the full canonical attribute and parameter list.
- [PHP Time API RFC intersection](docs/php-time-rfc-intersection.md): status of the PHP 8.6 and
  8.7 time RFCs, representation intersection, and polyfill assessment.

## At a glance

- Package: public R&D in `php-db/phpdb-types`; not published to Packagist. The final code moves
  into `php-db/phpdb` on the 2.0 line with history preserved.
- Namespace: `PhpDb\Sql\` for the SQL primitives; `PhpDb\` for `SchemaInterface` and
  `SchemaFactory`.
- PHP support: 8.4.1, 8.5, and 8.6.
- Type classes are non-final so driver packages can subclass them with vendor or later-edition
  types. `Type\*` classes implement only `TypeInterface`; declaration attributes belong to the
  matching `Ddl\Column\*` type and use minimal property contracts such as `LengthInterface`,
  `PrecisionInterface`, `ScaleInterface`, `CharacterSetInterface`, and `CollationInterface`.
- Runtime values are typed `Value\*` objects. Each extends the matching `Type\*` identity and
  implements `ValueInterface`, exposing only its payload through `public protected(set) $value`.
  Values do not carry declaration attributes such as column length, precision, or collation.
  There is no untyped `Argument\Value` wrapper and no string type map.
- `Argument\Literal` has closed factories for `int`, `bool`, `null`, and validated numeric text.
  Numeric validation follows the SQL:2023 underscore rule, allowing underscores between digits
  while rejecting leading, trailing, consecutive, or decimal-adjacent underscores.
- `Literal\TypedLiteral` wraps a typed value representation that carries both its type identity
  and its decoded payload.
- Identifying strings are never split. Useful names are explicit `Identifier`,
  `QualifiedIdentifier`, or `TableIdentifier` objects.
- `SchemaFactory` owns schema, prefix, separator, and backup resolution for schema-backed table
  identifiers.
- `Polyfill\SortDirection` provides the global `\SortDirection` enum on PHP 8.4.1 and 8.5.

## Validation

Run `composer check` for formatting, lint, static analysis, and the unit test suite.

## License

BSD-3-Clause. See [LICENSE](LICENSE).
