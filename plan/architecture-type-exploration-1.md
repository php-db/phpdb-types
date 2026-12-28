---
goal: Stabilize and migrate the php-db SQL type, value, literal, argument, and schema identity foundation
version: 1.0
date_created: 2026-12-27
last_updated: 2026-12-28
owner: php-db
status: 'In progress'
tags: [architecture, type, value, exploration]
---

# Introduction

![Status: In progress](https://img.shields.io/badge/status-In%20progress-yellow)

This plan covers the type exploration phase of `php-db/phpdb-types`. The repository was
repurposed from a SQL:2023 parser, AST, and platform compilation prototype into an exploration
of the SQL type, value, literal, argument, schema identity, and polyfill foundation for
`php-db` 2.0. Parser, statement, clause, query builder, predicate, platform compiler, and driver
execution code are out of scope.

## 1. Requirements & Constraints

- **REQ-001**: Retain only the foundation namespaces and files: `src/Argument`, `src/Literal`,
  `src/Type`, `src/Value`, `src/Polyfill`, `src/TableIdentifier.php`,
  `src/TableIdentifierInterface.php`, `src/SchemaFactory.php`, `src/SchemaInterface.php`,
  `src/TypeInterface.php`, `src/ValueInterface.php`, `src/ExpressionInterface.php`,
  `src/SqlInterface.php`, and the minimal supporting `src/Exception` contracts.
- **REQ-002**: `TypeInterface` is the single SQL type descriptor contract. Core `Type\*`
  descriptors currently cover the 13 retained SQL-92 base types; later-edition and vendor types
  belong in driver packages as subclasses. The SQL-92 bit string types were dropped by SQL:2003
  and are not part of the core.
- **REQ-003**: `Value\*` classes extend the matching `Type\*` descriptor and implement
  `ValueInterface` with a typed payload. Type and Value classes remain non-final and use
  `public protected(set)` hooked properties for validation.
- **REQ-004**: Runtime values are typed `PhpDb\Sql\Value\*` objects, each extending the matching
  `Type\*` descriptor and implementing `ValueInterface`. There is no untyped `Argument\Value`
  wrapper and no separate type descriptor field. `Argument\Literal` provides only closed `int`,
  `bool`, `null`, and validated numeric factories.
- **REQ-005**: Numeric literal validation follows the SQL:2023 `T662` underscore rule:
  underscores are allowed between digits only, not leading, trailing, consecutive, or adjacent
  to the decimal point. Validation uses `\z` anchoring to reject trailing newlines.
- **REQ-006**: `Argument\Identifier`, `Argument\QualifiedIdentifier`, and
  `TableIdentifierInterface` represent identity explicitly. No identifier class splits dotted
  strings.
- **REQ-007**: `SchemaFactory` owns schema, prefix, separator, and backup resolution and
  validation for schema-backed table identifiers.
- **REQ-008**: `Polyfill\SortDirection` is loaded through Composer `files` and provides the
  global `\SortDirection` enum on PHP 8.4.1 through 8.5.
- **SEC-001**: Runtime values must never be interpolated into SQL text by the foundation.
  `Argument\Literal` must not gain a runtime string factory.
- **CON-001**: This repository must not reintroduce a lexer, parser, statement or clause AST,
  predicate tree, query builder, platform compiler, capability profile, or driver execution
  layer.
- **CON-002**: No dependency on webware packages is allowed. The foundation uses php-db-owned
  classes only.
- **CON-003**: PHP support is 8.4.1, 8.5, and 8.6.
- **GUD-001**: Use named arguments for project API calls, including single-argument calls.
- **GUD-002**: Order union types with class and interface types before built-in types.
- **GUD-003**: Use ASCII hyphens only in authored documentation and messages. Never use em dash
  or en dash.
- **GUD-004**: Tests use PHPUnit attributes (`#[Test]`, `#[CoversClass]`, `#[DataProvider]`)
  and static assertions.

## 2. Implementation Steps

### Implementation Phase 1

- GOAL-001: Reset the repository to the retained type foundation and document its new purpose.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-001 | Remove the statement, predicate, platform, compiled statement, parameter container, and trusted raw SQL layers from `src/` and remove their tests from `test/`. Keep `src/Argument`, `src/Literal`, `src/Type`, `src/Value`, `src/Polyfill`, `TableIdentifier`, `SchemaFactory`, and the minimal supporting interfaces and exceptions. | ✅ | 2026-12-27 |
| TASK-002 | Trim `src/Exception/InvalidArgumentException.php` to the factory methods used by the retained foundation, schema factory, table identifier, type, value, and literal validation. | ✅ | 2026-12-27 |
| TASK-003 | Update `README.md`, `docs/architecture.md`, and create this plan to declare the repository scope as type exploration only. Retain `docs/sql-2023-baseline.md` and `docs/platforms/*.md` as SQL standard research reference. | ✅ | 2026-12-27 |
| TASK-004 | Update `composer.json` description and keywords to describe the type, value, literal, argument, and schema exploration instead of a parser or compiler. | ✅ | 2026-12-27 |
| TASK-005 | Run `mago format src test` and `composer check`; confirm all retained tests pass and formatting, lint, and static analysis are clean. | ✅ | 2026-12-27 |
| TASK-024 | Remove `src/Argument/Value.php` and `test/unit/Argument/ValueTest.php`. An untyped wrapper that accepts arbitrary payloads plus an optional `TypeInterface` descriptor lets callers bypass the typed `Value\*` model. Update README, architecture, and plan references so runtime values are typed `Value\*` objects only. | ✅ | 2026-12-28 |
| TASK-025 | Add `LengthInterface` (`$length`), `PrecisionInterface` (`$precision`), and `ScaleInterface` (`$scale`). Implement `LengthInterface` on `Character` and `Varchar`; `PrecisionInterface` on `Numeric`, `Decimal`, `Floating`, `Time`, and `Timestamp`; `ScaleInterface` on `Numeric` and `Decimal`. Rename the exact numeric `digits` property and constructor parameter to `precision`. | ✅ | 2026-12-28 |

### Implementation Phase 2

- GOAL-002: Audit the Type and Value vocabulary for completeness, validation, and driver
  extension rules.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-006 | Review every class in `src/Type/` against the retained base type definitions documented in `docs/architecture.md`. Confirm attributes, defaults, validation ranges, and accessors for `Character`, `Varchar`, `Numeric`, `Decimal`, `Integer`, `SmallInteger`, `Floating`, `Real`, `DoublePrecision`, `Date`, `Time`, `Timestamp`, and `Interval`. | | |
| TASK-007 | Review `src/Type/IntervalQualifier.php` and `src/Type/Interval.php` for all qualifier combinations and precision validation rules. Add focused tests for uncovered combinations and invalid attributes. | | |
| TASK-008 | Document and test the driver extension rules: driver type classes extend `PhpDb\Sql\Type\*`, implement `TypeInterface`, and override `public protected(set)` hooked properties with complete vendor validation. | | |
| TASK-009 | Document and test driver value subclass rules: driver value classes extend the matching `PhpDb\Sql\Value\*` class, inherit its type attributes, and validate payloads in the `value` hook. | | |
| TASK-010 | Decide whether any root marker interface is unnecessary for the foundation. Evaluate `SqlInterface` and `ExpressionInterface` usage by `Argument` nodes, `TableIdentifier`, and `Literal\TypedLiteral`; remove only interfaces with no remaining purpose. | | |

### Implementation Phase 3

- GOAL-003: Settle the literal and argument boundary before php-db migration.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-011 | Resolve the relationship between `Argument\Literal` and `Literal\TypedLiteral`. Document which type is produced by each construction path and which one future statement builders will accept. | | |
| TASK-012 | Review `Literal\TypedLiteral::fromSql()` naming and trust boundary now that no parser exists. Keep the trusted factory contract or rename it through a documented decision; runtime values must remain typed `Value\*` objects. | | |
| TASK-013 | Review the `Value\*` typed value representations for driver binding needs. Confirm that each value object's inherited `TypeInterface` attributes and `ValueInterface::getValue()` are sufficient for native driver binding. | | |
| TASK-014 | Review `Argument\Identifier`, `Argument\QualifiedIdentifier`, `TableIdentifier`, and `TableIdentifierInterface` for namespace and contract consistency. Remove stale references to AST nodes, builders, and removed architecture sections from docblocks. | | |

### Implementation Phase 4

- GOAL-004: Integrate the foundation into `php-db/phpdb` 2.0 and define the driver binding boundary.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-015 | Move the foundation classes and tests into `php-db/phpdb` on the 2.0 line with git history preserved. Add the `src/Polyfill/SortDirection.php` Composer `files` autoload entry. | | |
| TASK-016 | Define the driver binding contract: driver statements accept typed `PhpDb\Sql\Value\*` objects, read their type attributes through inherited `TypeInterface`, bind through native prepare and bind APIs, and adapt `Argument\Placeholder` to the driver placeholder style. | | |
| TASK-017 | Replace `quoteValue`-style platform APIs and the legacy parameter container path with bound typed `Value\*` parameters and platform identifier quoting for `Argument\Identifier` and `TableIdentifier`. | | |
| TASK-018 | Migrate `TableGateway`, `RowGateway`, and `Metadata` to `SchemaFactory` and `TableIdentifierInterface`. Remove the legacy `TableIdentifierFactory` behavior. | | |
| TASK-019 | Define the DDL column contract so a column composes a name, a `TypeInterface` descriptor, and constraints instead of one column class per SQL type. | | |
| TASK-020 | Add driver-level safety tests proving runtime values never appear in compiled SQL text and identifiers are quoted by the platform or driver. | | |

### Implementation Phase 5

- GOAL-005: Remove the legacy argument and type models from the phpdb 2.0 line.

| Task | Description | Completed | Date |
|------|-------------|-----------|------|
| TASK-021 | Replace the legacy `Sql\ArgumentInterface`, `Sql\ArgumentType`, and `Sql\Argument\*` classes in phpdb with the foundation argument objects. | | |
| TASK-022 | Remove legacy `ParameterType` and string-based type mapping where the `TypeInterface` and `ValueInterface` descriptors replace them. | | |
| TASK-023 | Confirm the phpdb 2.0 line contains no parser, AST, platform compiler, or builder code from this repository. Statement construction may be redesigned later as a separate task. | | |

## 3. Alternatives

- **ALT-001**: Continue building a SQL:2023 parser, AST, clause model, and platform compiler.
  Rejected because the drivers and database servers already parse, prepare, and execute SQL;
  the prototype duplicated their responsibilities and drifted into interface accumulation.
- **ALT-002**: Keep the legacy phpdb argument and parameter model. Rejected because it mixes
  values, identifiers, and raw literal fragments and cannot express type descriptors or typed
  values safely.
- **ALT-003**: Keep one DDL column class per SQL type. Rejected because type descriptors already
  carry length, precision, scale, time zone, and interval attributes; driver packages extend the
  descriptors instead.
- **ALT-004**: Build the parser first and add type safety later. Rejected because safety at the
  driver boundary depends on typed values and identifiers, not on SQL text parsing.

## 4. Dependencies

- **DEP-001**: PHP 8.4.1 or later for property hooks and asymmetric visibility.
- **DEP-002**: `php-db/phpdb` 2.0 line as the destination for the migrated foundation.
- **DEP-003**: `php-db` driver packages for binding typed `Value\*` objects, exposing server
  capabilities, and quoting identifiers.
- **DEP-004**: `php-db/phpdb-qa-tools` as the development-only QA tooling dependency.
- **DEP-005**: PHPUnit 12 and Mago through `composer check`.

## 5. Files

- **FILE-001**: `src/TypeInterface.php`, `src/ValueInterface.php`, and `src/Type/*.php`
- **FILE-002**: `src/Value/*.php`
- **FILE-003**: `src/Argument/*.php`
- **FILE-004**: `src/Literal/*.php`
- **FILE-005**: `src/TableIdentifier.php`, `src/TableIdentifierInterface.php`, `src/SchemaFactory.php`,
  and `src/SchemaInterface.php`
- **FILE-006**: `src/Polyfill/SortDirection.php`
- **FILE-007**: `src/Exception/ExceptionInterface.php`,
  `src/Exception/InvalidArgumentExceptionInterface.php`, and
  `src/Exception/InvalidArgumentException.php`
- **FILE-008**: `test/unit/Argument/*.php`, `test/unit/Literal/*.php`, `test/unit/Type/*.php`,
  `test/unit/Value/*.php`, `test/unit/Schema/*.php`, and `test/unit/TableIdentifierTest.php`
- **FILE-009**: `README.md`, `docs/architecture.md`, and
  `plan/architecture-type-exploration-1.md`
- **FILE-010**: `docs/sql-2023-baseline.md` and `docs/platforms/*.md` as retained research
  references
- **FILE-011**: `composer.json`

## 6. Testing

- **TEST-001**: `test/unit/Type/TypeVocabularyTest.php` covers all base type descriptors,
  interval qualifiers, attributes, hooks, and driver-style subclasses.
- **TEST-002**: `test/unit/Type/IntervalQualifierTest.php` covers qualifier validity and
  precision rules.
- **TEST-003**: `test/unit/Value/ValueTypesTest.php` and `test/unit/Value/ValueHookTest.php`
  cover typed payloads, inherited type attributes, and hook validation.
- **TEST-004**: `test/unit/Argument/IdentifierTest.php`, `PlaceholderTest.php`, and
  `LiteralTest.php` cover identity, placeholder shape, closed literal factories, SQL:2023
  underscore grouping, and invalid input.
- **TEST-005**: `test/unit/Literal/LiteralTest.php` covers `TypedLiteral` type and payload
  accessors and construction boundaries.
- **TEST-006**: `test/unit/Schema/SchemaFactoryTest.php` and `test/unit/TableIdentifierTest.php`
  cover schema enum validation, call-time and configured precedence, map validation, prefix and
  separator resolution, and accessors.
- **TEST-007**: `test/unit/Polyfill/SortDirectionTest.php` covers the Ascending and Descending
  enum cases and the absence of a namespaced duplicate.
- **TEST-008**: Future driver binding tests must prove runtime values are passed as typed
  `Value\*` objects, their type attributes are preserved, identifiers are quoted whole, and no
  value is rendered into SQL text.

## 7. Risks & Assumptions

- **RISK-001**: Scope creep back into parser, AST, query builder, or platform design. Mitigation:
  enforce `CON-001` and reject tasks that require SQL text construction.
- **RISK-002**: Core type classes limited to SQL-92 base types may not cover every vendor type.
  Mitigation: keep classes non-final and document driver subclass rules.
- **RISK-003**: Moving the argument model into phpdb 2.0 breaks legacy drivers that expect
  strings and `ParameterType` mapping. Mitigation: define the driver binding contract in
  TASK-016 before removing the legacy model.
- **RISK-004**: `Argument\Literal` and `Literal\TypedLiteral` overlap and cause confusion.
  Mitigation: resolve their roles in TASK-011 before migration.
- **ASSUMPTION-001**: Driver extensions can bind typed values or normalize them from the PHP
  payload without a separate parameter type map.
- **ASSUMPTION-002**: SQL standard research documents remain useful as reference but do not
  commit this repository to parser or platform work.

## 8. Related Specifications / Further Reading

- [SQL:2023 baseline and platform support](../docs/sql-2023-baseline.md)
- [PostgreSQL lexical structure and underscore numeric literals](https://www.postgresql.org/docs/devel/sql-syntax-lexical.html)
- [PHP property hooks](https://www.php.net/manual/en/language.oop5.property-hooks.php)
- [PHP asymmetric visibility](https://www.php.net/manual/en/language.oop5.visibility.php)
