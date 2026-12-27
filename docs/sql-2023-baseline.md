# SQL:2023 Baseline and Platform Support

Status: Formal R&D baseline, 2026-12-27
Applies to: php-db 2.x and 3.x SQL layer
Related: [Architecture](architecture.md), [platform support snapshots](platforms/mysql.md)

## Decision

The parser targets **SQL:2023** as its input syntax and feature vocabulary. The mandatory
cross-driver floor is the **SQL:2023 Common Profile (2026-12-27 snapshot)**: the SQL:2023
client-language features and high-value optional features that every current LTS release in the
supported MySQL, MariaDB, PostgreSQL, and SQLite families can execute, natively or through a
deterministic dialect rewrite.

The baseline is not full SQL:2023 Core, and it is not SQL-92.

| Measure | Result |
|---|---|
| PostgreSQL 19 published full Core conformance | at least 170 of 177 mandatory Core features = **96.0%** |
| SQL:2023 Core client-language subset common to all tested LTS engines | 98 of 118 = **83.1%** |
| High-value optional set common on the oldest-LTS floor | 22 of 55 = **40.0%** |
| High-value optional set common on newest LTS only | 24 of 55 = **43.6%** |
| Combined tested surface on the oldest-LTS floor | 120 of 173 = **69.4%** |
| Combined tested surface on newest LTS only | 122 of 173 = **70.5%** |

The Common Profile is the mandatory floor. A feature outside it is not forbidden: the parser
still accepts the broader SQL:2023 grammar, the AST represents it, and a driver either supports,
rewrites, or rejects it through its capability set and `GuardPlatform`.

## Why SQL:2023 and not SQL-92

SQL-92 is too low a baseline for the current engines. Every tested LTS release supports
substantial SQL:1999 and later surface that the Common Profile can safely require, including
CTEs, recursive CTEs, window functions, named windows, `ROWS` and `RANGE` window frames, `IS
DISTINCT FROM`, truth-value predicates, `OFFSET ... FETCH`, `INTERSECT`, `NATURAL JOIN`, `JOIN
... USING`, row constructors, boolean literals, and `COLLATE`. Labeling those as optional
extensions would either gate broadly portable SQL or misrepresent the modern standard to users.

SQL:2023 is the accepted vocabulary because it is the newest consolidated edition and its feature
identifiers describe the constructs current engines actually ship. The feature ids also give the
capability model a stable naming language for driver differences that are not tied to a single
vendor.

## Why not make full SQL:2023 Core the mandatory floor

Full SQL:2023 Core is not portable across the platform families. PostgreSQL is the only engine
in this study with a published full-Core figure, and even it states "at least 170 of 177" rather
than complete conformance. MySQL and MariaDB publish no numeric Core percentage. SQLite has
structural gaps in Core areas such as schemas, privileges, quantified subquery comparisons,
typed datetime literals, and view check options.

A mandatory full Core floor would therefore be PostgreSQL-shaped, not cross-platform. The Common
Profile keeps the mandatory floor at the intersection while preserving SQL:2023 as the syntax
ceiling and capability vocabulary.

## Versions in this snapshot

The snapshot date is 2026-12-27. The newest LTS release in each family sets the headline support
case; the oldest in-support LTS or oldest supported PostgreSQL major sets the compatibility floor.

| Engine | Tested version | Role | Support window |
|---|---|---|---|
| MySQL | 8.4.13 | 8.4 LTS, older current LTS | Released 2024-04-30; premier to 2029-04-30; extended to 2032-04-30 |
| MySQL | 9.7.4 | 9.7 LTS, newest LTS | Released 2026-04-21; premier to 2031-04-30; extended to 2034-04-30 |
| MariaDB | 10.11.20 | Oldest current LTS | Released 2023-02-16; community support ends 2028-02-16 |
| MariaDB | 12.3.4 | Newest current LTS | Released 2026-05-28; community support ends 2029-06-12 |
| PostgreSQL | 15.20 | Oldest supported major | Released 2022-10-13; end of life 2027-11-11 |
| PostgreSQL | 19.0 | Newest major | Released 2026-11-19; end of life 2031-11-19 |
| SQLite | 3.55.0 current stable; probes ran on 3.53.4 | Latest stable | Released 2026-12-07; SQLite supports only the latest release |

MySQL 26.10 is an Innovation release, not an LTS release. MariaDB 11.4 and 11.8 are also current
LTS releases, and PostgreSQL 16, 17, and 18 are also supported, but those intermediate versions
were not separately probed. SQLite has no LTS model; its 3.54 and 3.55 release notes contain no
changes to the probed SQL features.

## Methodology

- **Core source:** PostgreSQL 19 Appendix D lists SQL:2023 conformance features and marks which
  are Core. The appendix as parsed here contains 176 Core identifiers. The probe set takes the
  118 client-language and schema-operation identifiers and excludes 58 server and runtime
  identifiers from groups such as cursors, SQL-invoked routines, transactions, host binding,
  SQLSTATE, information schema, module language, and distinct types.
- **Optional source:** 55 high-value optional features selected from the ISO/IEC 9075-2
  SQL:2023 Foundation feature list and the parser's target feature set. They cover CTEs, window
  functions and frames, grouping, joins, set operators, pagination, DML extensions, literals,
  JSON functions, and schema-object features.
- **Execution:** live engines were probed with standard SQL first. If standard syntax failed, a
  documented dialect equivalent was executed and the feature was recorded as `translated`. If
  neither executed, it was recorded as `unsupported`. Each probe asserted the expected result or
  error, not only that a statement parsed.
- **Not ISO certification:** these figures are measured feature coverage over the declared probe
  sets. They are not formal conformance certificates. Only PostgreSQL publishes a numeric
  full-Core claim. The PostgreSQL prose says 177 mandatory Core features while the parsed
  appendix exposes 176 Core identifiers, so the published 170/177 figure is quoted as the
  vendor claim and the client subset percentages are reported over the 118 probed identifiers.

## Results by engine

### SQL:2023 Core, client-language subset (118 features)

| Engine | Native | Translated | Supported | Unsupported | Coverage |
|---|---:|---:|---:|---:|---:|
| MySQL 8.4.13 | 113 | 2 | 115 | 3 | 97.5% |
| MySQL 9.7.4 | 113 | 2 | 115 | 3 | 97.5% |
| MariaDB 10.11.20 | 113 | 2 | 115 | 3 | 97.5% |
| MariaDB 12.3.4 | 113 | 2 | 115 | 3 | 97.5% |
| PostgreSQL 15.20 | 118 | 0 | 118 | 0 | 100.0% |
| PostgreSQL 19.0 | 118 | 0 | 118 | 0 | 100.0% |
| SQLite current feature set | 91 | 8 | 99 | 19 | 83.9% |
| **Common Profile floor** | | | **98/118** | | **83.1%** |

### High-value optional feature set (55 features)

| Engine | Native | Translated | Supported | Unsupported | Coverage |
|---|---:|---:|---:|---:|---:|
| MySQL 8.4.13 | 27 | 7 | 34 | 21 | 61.8% |
| MySQL 9.7.4 | 27 | 7 | 34 | 21 | 61.8% |
| MariaDB 10.11.20 | 26 | 5 | 31 | 24 | 56.4% |
| MariaDB 12.3.4 | 28 | 5 | 33 | 22 | 60.0% |
| PostgreSQL 15.20 | 48 | 0 | 48 | 7 | 87.3% |
| PostgreSQL 19.0 | 52 | 0 | 52 | 3 | 94.5% |
| SQLite current feature set | 27 | 4 | 31 | 24 | 56.4% |
| **Common Profile floor** | | | **22/55** | | **40.0%** |

## The SQL:2023 Common Profile

### Core client-language set: 98 of 118 identifiers

The Common Profile includes every one of the 118 Core client-language identifiers except these 20,
which are not common to all tested LTS floors:

| Feature | Scope | Failing platform family |
|---|---|---|
| `E051-09` | Rename columns in the `FROM` clause | MySQL, MariaDB, SQLite |
| `E061-07` | Quantified comparison predicate | SQLite |
| `E061-12` | Subqueries in quantified comparison predicate | SQLite |
| `E141-07` | Column defaults (`DEFAULT` in `VALUES`) | SQLite |
| `E141-08` | `NOT NULL` inferred on `PRIMARY KEY` | SQLite |
| `E141-10` | Foreign-key columns in any order | MySQL, MariaDB |
| `F031-03` | `GRANT` statement | SQLite |
| `F031-13` | `DROP TABLE ... RESTRICT` | SQLite |
| `F031-16` | `DROP VIEW ... RESTRICT` | SQLite |
| `F031-19` | `REVOKE ... RESTRICT` | MySQL, MariaDB, SQLite |
| `F051-01` | `DATE` data type and literal | SQLite |
| `F051-02` | `TIME` data type and literal | SQLite |
| `F051-03` | `TIMESTAMP` data type and literal | SQLite |
| `F051-04` | Comparison on `DATE`, `TIME`, and `TIMESTAMP` | SQLite |
| `F051-05` | `CAST` between datetime types and character strings | SQLite |
| `F221` | Explicit defaults | SQLite |
| `F311-01` | `CREATE SCHEMA` | SQLite |
| `F311-04` | `CREATE VIEW ... WITH CHECK OPTION` | SQLite |
| `F311-05` | `GRANT` statement | SQLite |
| `F481` | Expanded `NULL` predicate (`IS UNKNOWN`) | SQLite |

Features outside the Common Profile may still be supported natively by a given driver. For
example, PostgreSQL supports all 118 Core client-language features, and MySQL and MariaDB support
most of the SQLite-only exclusions. Being outside the profile means no cross-driver guarantee, so
the capability model must gate it.

### Optional set: 22 of 55 features

The optional floor profile contains these 22 features, grouped by purpose:

- **CTEs:** `CTE`, `RECURSIVE_CTE`, `CTE_IN_SUBQUERY`, `WITH_INSERT`
- **Windows:** `WINDOW_FUNCTION`, `NAMED_WINDOW`, `WINDOW_FRAME_ROWS`, `WINDOW_FRAME_RANGE`
- **Predicates and literals:** `IS_DISTINCT_FROM`, `IS_TRUTH_VALUE`, `BOOLEAN_LITERAL`,
  `COLLATE_CLAUSE`
- **Pagination:** `OFFSET_FETCH`, `FETCH_FIRST`, `OFFSET_ROWS`
- **Set operators and joins:** `INTERSECT`, `NATURAL_JOIN`, `JOIN_USING`
- **DML and row values:** `INSERT_DEFAULT_VALUES`, `MULTI_ROW_VALUES`, `INSERT_SELECT`,
  `ROW_CONSTRUCTOR`

All four engine families support every profile feature on the oldest LTS floor, with
deterministic translations where standard syntax differs. The per-platform documents record
those translations.

Of the 33 optional probes outside the profile, newest-LTS support is distributed as follows.
This is why they remain capability-gated instead of being shipped as generic base behavior.

| Newest-LTS footprint | Count | Features |
|---|---:|---|
| Only outside the oldest-LTS floor | 2 | `WITH_DML`, `JSON_OBJECT` |
| MariaDB, PostgreSQL, SQLite | 1 | `RETURNING` |
| MySQL, MariaDB, PostgreSQL | 6 | `ROLLUP`, `INTERSECT_ALL`, `EXCEPT_ALL`, `TRIM_MULTI_CHAR`, `GREATEST_LEAST`, `JSON_VALUE` |
| MySQL, PostgreSQL | 4 | `GROUPING_FUNCTION`, `LATERAL`, `ANY_VALUE`, `TABLE_STATEMENT` |
| MariaDB, PostgreSQL | 2 | `FETCH_WITH_TIES`, `VALUES_DERIVED_TABLE` |
| PostgreSQL, SQLite | 6 | `WINDOW_FRAME_GROUPS`, `FILTER`, `NULLS_ORDERING`, `FULL_OUTER_JOIN`, `ROW_VALUE_ASSIGNMENT`, `UNDERSCORE_NUMERIC` |
| PostgreSQL only | 9 | `CTE_SEARCH_CYCLE`, `CUBE`, `GROUPING_SETS`, `MERGE`, `UNIQUE_NULLS_NOT_DISTINCT`, `UNICODE_STRING_LITERAL`, `SIMILAR_TO`, `AT_TIME_ZONE`, `OVERLAY` |
| None | 3 | `FETCH_PERCENT`, `MATCH_RECOGNIZE`, `SQL_PSM_BLOCK` |

MySQL 8.4 and 9.7 produced identical results on all 173 probes. MariaDB 12.3 adds `WITH` on
`UPDATE` and `VALUES` derived tables over 10.11. PostgreSQL 19 adds `ANY_VALUE`,
underscore numeric literals, `JSON_VALUE`, and standard-form `JSON_OBJECT` over 15.

## Capability model consequences

- The Common Profile is **mandatory**: every driver platform must render every profile feature in
  standard form or through a deterministic rewrite. `GuardPlatform` never rejects a profile
  feature for a supported LTS version.
- Every feature outside the profile is **capability-tagged**. The driver package owns the
  decision, rewriter, or `UnsupportedFeatureException`, based on its detected version and flavor.
- The base package must not ship cross-platform rewrites or fallback implementations for
  PostgreSQL-only, MySQL-only, or otherwise non-common features. Those belong in the driver
  packages.
- The core SQL-92 `Type\*` descriptor vocabulary decision in
  [architecture section 12.11](architecture.md) is a type-vocabulary decision and is unchanged by
  this baseline. Later-edition and vendor types remain driver-owned.

## Implementation status

The capability taxonomy is aligned as of TASK-054. `SqlFeature::CORE` is the aggregate marker for
the 98 common Core client-language features; `SqlFeature::isBaseline()` marks `CORE` and the 22
optional-profile features as mandatory; every other case, including the 20 non-common Core client
features and non-profile optional features, is capability-gated. `Capabilities::supports()` always
accepts baseline features and only listed non-profile features, and `CapabilitiesTest` covers the
classification. Where a probe name maps to a SQL standard feature id, `SqlFeature` keeps the
standard id: for example `T054` is `GREATEST`/`LEAST`, `T056` is multi-character `TRIM`, `T626` is
`ANY_VALUE`, `T662` is underscore numeric literals, and `F292` is `UNIQUE NULLS NOT DISTINCT`.
The parser and AST still implement only a subset of the Common Profile;
`GuardPlatform`, feature tagging on AST nodes, and driver capability profiles remain planned in
TASK-027 and TASK-029 through TASK-032. The platform documents are R&D snapshots and will move
into their respective driver packages when the parser and drivers migrate.

## Platform snapshots

- [MySQL](platforms/mysql.md): MySQL 8.4 LTS and 9.7 LTS
- [MariaDB](platforms/mariadb.md): MariaDB 10.11 LTS and 12.3 LTS
- [PostgreSQL](platforms/postgresql.md): PostgreSQL 15 and 19
- [SQLite](platforms/sqlite.md): SQLite current stable

## Maintenance

Re-run the probe sets whenever a driver's oldest supported LTS changes, a vendor adds or removes
a capability, or a new SQL standard feature becomes relevant to the grammar. Update the snapshot
date, the platform documents, and the capability tests together. Do not move the baseline floor
without recording the new snapshot and the platform evidence in this document.

## Sources

- [PostgreSQL 19 SQL conformance](https://www.postgresql.org/docs/19/features.html) and its
  Appendix D supported and unsupported feature lists
- [PostgreSQL versioning policy](https://www.postgresql.org/support/versioning/)
- [MySQL release model](https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/mysql-releases.html)
- MariaDB maintenance and support lifecycle data
- [SQLite release history](https://www.sqlite.org/changes.html) and SQLite datatype and
  omission documentation
- ISO/IEC 9075-2 SQL:2023 Foundation feature list
