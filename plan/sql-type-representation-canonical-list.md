# SQL:2023 Type Representation Canonical List

Status: Reference research, 2026-12-28

Purpose: record what ISO/IEC 9075-2:2023 classifies as predefined data types and the complete set
of canonical attributes those types can carry, so the 2.0 type representation does not omit a
type parameter or invent a classification the standard does not make.

## Sources

- ISO/IEC 9075-2:2023(E), 4.2.2 Naming of predefined types
- ISO/IEC 9075-2:2023(E), 4.3.1 Introduction to character strings
- ISO/IEC 9075-2:2023(E), 6.1 `<data type>` and the related productions for numeric, datetime,
  interval, collection, row, and reference types
- The SQL:2023 4.2.2 type list is the authority for type names. Vendor type systems are not.

## Classification answers

### DOUBLE PRECISION

`DOUBLE PRECISION` is a predefined data type in its own right. ISO/IEC 9075-2:2023 4.2.2 lists
it by the keyword phrase `DOUBLE PRECISION` and groups it with `FLOAT` and `REAL` as the
approximate numeric types. It is not an alias for `FLOAT` or `REAL`. It has no precision parameter
in the standard grammar. `DOUBLE` alone is not a standard predefined type name.

### NUMERIC and DECIMAL

`NUMERIC` and `DECIMAL` are two distinct predefined data types. ISO/IEC 9075-2:2023 4.2.2 lists
both as predefined types and groups both with `SMALLINT`, `INTEGER`, and `BIGINT` as exact numeric
types. Neither is an alias for the other. The grammar alternative `DEC` is a spelling for
`DECIMAL`; it is not listed as a separate predefined type name in 4.2.2.

The standard also states at 4.2.1 that every predefined data type is a subtype of itself and of no
other data types. That makes the distinct names nominal types, not a subtype hierarchy.

## SQL:2023 Foundation predefined data types

The 4.2.2 keyword list uses `TIME` and `TIMESTAMP` as keywords, and the prose defines the time and
timestamp types as the with-time-zone and without-time-zone forms. The canonical type names are:

| Family | Canonical type name | Standard notes |
|---|---|---|
| Character string | `CHARACTER` | Fixed length. Length optional in grammar. |
| Character string | `CHARACTER VARYING` | Variable length. Length required in grammar. |
| Character string | `CHARACTER LARGE OBJECT` | Large object length optional in grammar. |
| Binary string | `BINARY` | Fixed length. Length optional in grammar. |
| Binary string | `BINARY VARYING` | Variable length. Length required in grammar. |
| Binary string | `BINARY LARGE OBJECT` | Large object length optional in grammar. |
| Exact numeric | `NUMERIC` | Optional precision and scale. |
| Exact numeric | `DECIMAL` | Optional precision and scale. Distinct from `NUMERIC`. |
| Exact numeric | `SMALLINT` | No explicit precision parameter. |
| Exact numeric | `INTEGER` | No explicit precision parameter. |
| Exact numeric | `BIGINT` | No explicit precision parameter. |
| Approximate numeric | `FLOAT` | Optional binary precision. |
| Approximate numeric | `REAL` | No explicit precision parameter. |
| Approximate numeric | `DOUBLE PRECISION` | No explicit precision parameter. |
| Decimal floating-point | `DECFLOAT` | Optional decimal precision. |
| Boolean | `BOOLEAN` | No parameters. |
| Datetime | `DATE` | No parameters. |
| Datetime | `TIME WITHOUT TIME ZONE` | Optional time fractional seconds precision. |
| Datetime | `TIME WITH TIME ZONE` | Optional time fractional seconds precision. |
| Datetime | `TIMESTAMP WITHOUT TIME ZONE` | Optional timestamp fractional seconds precision. |
| Datetime | `TIMESTAMP WITH TIME ZONE` | Optional timestamp fractional seconds precision. |
| Interval | `INTERVAL` | Required interval qualifier and qualifier-dependent precisions. |
| JSON | `JSON` | No parameters. |

`TABLE` and `DESCRIPTOR` are type designators for generic table and descriptor parameter types.
4.2.2 excludes them from column, domain, and non-polymorphic table function parameter types.

SQL/XML (ISO/IEC 9075-14) and other SQL parts modify the Foundation type list. `XML` is not in
the Foundation 4.2.2 keyword list and is an extension type, not a Foundation predefined type.
Driver and vendor types are also outside this list.

### Alternate spellings in the standard grammar

These map to the canonical type names above. They are spellings, not additional predefined types.

| Canonical name | Alternate grammar spelling |
|---|---|
| `CHARACTER` | `CHAR`, `NATIONAL CHARACTER`, `NATIONAL CHAR`, `NCHAR` |
| `CHARACTER VARYING` | `CHAR VARYING`, `VARCHAR`, `NATIONAL CHARACTER VARYING`, `NATIONAL CHAR VARYING`, `NCHAR VARYING` |
| `CHARACTER LARGE OBJECT` | `CHAR LARGE OBJECT`, `CLOB`, `NATIONAL CHARACTER LARGE OBJECT`, `NCHAR LARGE OBJECT`, `NCLOB` |
| `BINARY VARYING` | `VARBINARY` |
| `BINARY LARGE OBJECT` | `BLOB` |
| `DECIMAL` | `DEC` |
| `INTEGER` | `INT` |
| `TIME WITHOUT TIME ZONE` | `TIME` when the optional time zone clause is omitted |
| `TIMESTAMP WITHOUT TIME ZONE` | `TIMESTAMP` when the optional time zone clause is omitted |

ISO/IEC 9075-2:2023 4.3.1 states that `NATIONAL CHARACTER`, `NATIONAL CHARACTER VARYING`, and
`NATIONAL CHARACTER LARGE OBJECT` are represented as `CHARACTER`, `CHARACTER VARYING`, and
`CHARACTER LARGE OBJECT`, respectively, with an implementation-defined character set.

## Model keyword preference

The standard selects the grammar spelling. The 2.0 model uses the spelling most widely supported
across the drivers as its canonical keyword. Standard or alternate spellings remain available as
the alias. For example, the model keyword is `VARCHAR`, with `CHARACTER VARYING` as the alias,
not the reverse. The same rule applies to every family where multiple spellings exist.

`DATETIME` is a driver-level type rather than a SQL:2023 Foundation predefined type. It is in
current scope alongside `TIMESTAMP`; each driver package may provide its own flavor.

## Canonical attribute and parameter list

This is the complete list of attributes and parameters that can appear in a SQL:2023 Foundation
type expression. The same grammar word can have type-family-specific meaning, as noted.

| Canonical attribute | Grammar production | Applies to | Allowed values and notes |
|---|---|---|---|
| Character length | `<character length>` = `<length>` [`<char length units>`] | `CHARACTER`, `CHARACTER VARYING`, national variants | Unsigned integer. Optional for `CHARACTER`, required for `CHARACTER VARYING`. |
| Binary length | `<length>` | `BINARY`, `BINARY VARYING` | Unsigned integer. Optional for `BINARY`, required for `BINARY VARYING`. |
| Large object length | `<large object length>` = `<length>` [`<multiplier>`] or `<large object length token>` | `CHARACTER LARGE OBJECT`, `BINARY LARGE OBJECT` | Unsigned integer with optional multiplier, or token form. Optional in grammar. |
| Large object length multiplier | `<multiplier>` | Large object length | One of `K`, `M`, `G`, `T`, `P`. |
| Character length units | `<char length units>` | Character length and character large object length | `CHARACTERS` or `OCTETS`. |
| Character set | `<character set specification>` | Character string types and national variants | Standard character set name, implementation-defined name, or user-defined name. Optional. National forms imply an implementation-defined character set. |
| Collation | `<collation name>` in `COLLATE` clause | Character string types and national variants | Schema-qualified collation name. Optional. |
| Exact numeric precision | `<precision>` | `NUMERIC`, `DECIMAL` | Unsigned integer digits precision. Optional in grammar. Implementation-defined when omitted. |
| Exact numeric scale | `<scale>` | `NUMERIC`, `DECIMAL` | Unsigned integer. Optional; present after precision. Defaults to 0 when omitted with precision present. |
| Approximate numeric precision | `<precision>` | `FLOAT` | Unsigned integer binary precision. Optional only on `FLOAT`. `REAL` and `DOUBLE PRECISION` have implementation-defined precision and no syntax parameter. |
| Decimal floating-point precision | `<precision>` | `DECFLOAT` | Unsigned integer decimal digits precision. Optional in grammar. |
| Time fractional seconds precision | `<time fractional seconds precision>` via `<time precision>` | `TIME WITH TIME ZONE`, `TIME WITHOUT TIME ZONE` | Unsigned integer. Optional in grammar. |
| Timestamp fractional seconds precision | `<time fractional seconds precision>` via `<timestamp precision>` | `TIMESTAMP WITH TIME ZONE`, `TIMESTAMP WITHOUT TIME ZONE` | Unsigned integer. Optional in grammar. |
| Time zone attribute | `<with or without time zone>` | `TIME`, `TIMESTAMP` | `WITH TIME ZONE` or `WITHOUT TIME ZONE`. Selects the type name variant. Omitted means `WITHOUT TIME ZONE`. |
| Interval qualifier | `<interval qualifier>` | `INTERVAL` | Required. Start field to end field, or a single datetime field. |
| Interval leading field precision | `<interval leading field precision>` | Interval start field or single datetime field, including single `SECOND` | Unsigned integer. Optional. Applies to the first field of the qualifier. |
| Interval fractional seconds precision | `<interval fractional seconds precision>` | Interval end field `SECOND` or single `SECOND` | Unsigned integer. Optional and only allowed when the qualifier includes a `SECOND` field. |
| Array maximum cardinality | `<maximum cardinality>` | `ARRAY` constructed type | Unsigned integer. Optional in brackets after `ARRAY`. |

### Interval qualifier fields and legal combinations

The primary datetime fields are `YEAR`, `MONTH`, `DAY`, `HOUR`, `MINUTE`, and `SECOND`. The legal
`<interval qualifier>` forms are:

- Single fields: `YEAR`, `MONTH`, `DAY`, `HOUR`, `MINUTE`, `SECOND`
- Ranges: `YEAR TO MONTH`, `DAY TO HOUR`, `DAY TO MINUTE`, `DAY TO SECOND`, `HOUR TO MINUTE`,
  `HOUR TO SECOND`, `MINUTE TO SECOND`

The qualifier is required for `INTERVAL`. Leading field precision applies to the first field of
the qualifier. Fractional seconds precision applies only when the final field is `SECOND`.

## Constructed type parameters

These are data type constructors, not predefined type names, but they are part of the complete
type expression surface in SQL:2023.

| Constructed type | Grammar shape | Parameters |
|---|---|---|
| Array type | `<data type> ARRAY [ <maximum cardinality> ]` | Element data type and optional maximum cardinality. |
| Multiset type | `<data type> MULTISET` | Element data type. |
| Row type | `ROW ( <field definition>, ... )` | Ordered field definitions, each a field name plus a data type. |
| Reference type | `REF ( <referenced type> ) [ SCOPE <table name> ]` | Referenced user-defined type and optional scope table name. |
| User-defined distinct type | Distinct type definition | Source data type from which the distinct type is created. |
| User-defined structured type | Structured type definition | Attributes, methods, and subtype relationships. |

## Not type attributes

The following are not part of a SQL data type descriptor and must not be folded into the type
representation:

- Nullability
- Default values
- Identity or generated-value attributes
- Column, table, or domain constraints
- Storage, indexing, and physical attributes
- Expression-level collation derivation

Those belong to columns, domains, or expression contexts, not to the type descriptor.

## Current model coverage

The retained `Type\*` classes started as the SQL-92 base vocabulary, not the SQL:2023 4.2.2 list.

- Present in SQL:2023 and represented: `CHARACTER`, `CHARACTER VARYING`, `NUMERIC`, `DECIMAL`,
  `SMALLINT`, `INTEGER`, `FLOAT`, `REAL`, `DOUBLE PRECISION`, `DATE`, `TIME`, `TIMESTAMP`,
  `INTERVAL`.
- Removed from the model: `BIT` and `BIT VARYING`. SQL-92 and SQL:1999 defined them; SQL:2003
  dropped them. They are not in SQL:2023 4.2.2. The SQL-92 base type vocabulary recorded under
  TASK-050 included them, and they survived the reset until this was reconciled with the
  SQL:2023 list on 2026-12-28. Driver packages may add vendor `BIT` flavors.
- Missing from the model: `CHARACTER LARGE OBJECT`, `BINARY`, `BINARY VARYING`,
  `BINARY LARGE OBJECT`, `BIGINT`, `DECFLOAT`, `BOOLEAN`, `JSON`.
- Missing attribute surface: character length units, large object length multiplier, collation,
  and structured character set specification.
- Standard type-variant gap: SQL:2023 defines `TIME WITHOUT TIME ZONE`, `TIME WITH TIME ZONE`,
  `TIMESTAMP WITHOUT TIME ZONE`, and `TIMESTAMP WITH TIME ZONE` as separate data types. The
  current `Time` and `Timestamp` classes use a `withTimeZone` flag instead.
- Standard qualifier gap: the interval qualifier is currently an enum and must become a
  keyword-bearing representation. Single `SECOND` permits leading field precision in the
  standard grammar, while fractional seconds precision is valid only when the qualifier includes
  a `SECOND` field.
- Current `IntervalQualifier::allowsLeadingPrecision()` returns false for `SECOND`. The SQL
  grammar for a single datetime field allows `SECOND` with an interval leading field precision
  and an optional fractional seconds precision. That rule needs correction when the enum is
  replaced.
