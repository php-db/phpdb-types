# SQLite Platform Support

Status: R&D support snapshot, 2026-12-27
Future home: `phpdb-sqlite` driver package
Baseline: [SQL:2023 Common Profile](../sql-2023-baseline.md)

## Versions

SQLite has no LTS lines: only the latest stable release is supported. SQLite 3.55.0 was released
on 2026-12-07 and is the current stable release. The probes ran through PHP PDO SQLite 3.53.4;
the 3.54 and 3.55 release notes show no changes to the probed SQL features. SQLite does not
publish a numeric SQL:2023 Core conformance percentage; the figures below are measured probes.

## Summary

| Metric | SQLite 3.55.0 feature set (probed on 3.53.4) |
|---|---|
| SQL:2023 Core client-language subset (118) | 91 native + 8 translated = 99/118 (83.9%); 19 unsupported |
| High-value optional set (55) | 27 native + 4 translated = 31/55 (56.4%); 24 unsupported |
| SQL:2023 Common Profile | 98/98 Core features and 22/22 optional features supported |

## SQL:2023 Core, client-language subset

The Core probe set is the 118 client-language feature identifiers from the SQL:2023 Core
conformance list. `Native` means standard SQL executed; `Translated` means a deterministic dialect
rewrite executed; `Unsupported` means neither executed.

SQLite supports 99/118 Core client-language probes (83.9%): 91 natively and 8 through
transliteration. Nineteen Core features are unsupported, including typed datetime literals,
quantified subqueries, schemas, privileges, and view check options.

| Group | Scope | Supported |
|---|---|---|
| `E011` | Numeric data types | 7/7 |
| `E021` | Character data types | 13/13 (4 translated) |
| `E031` | Identifiers | 4/4 |
| `E051` | Basic query specification | 8/9 (1 unsupported) |
| `E061` | Basic predicates and search conditions | 12/14 (2 unsupported) |
| `E071` | Basic query expressions | 6/6 (2 translated) |
| `E091` | Set functions | 8/8 |
| `E101` | Basic data manipulation | 4/4 |
| `E111` | Single row SELECT statement | 1/1 |
| `E131` | Null value support (nulls in lieu of values) | 1/1 |
| `E141` | Basic integrity constraints | 7/9 (2 unsupported) |
| `E161` | SQL comments using leading double minus | 1/1 |
| `F031` | Basic schema manipulation | 4/8 (4 unsupported) |
| `F041` | Basic joined table | 8/8 |
| `F051` | Basic date and time | 4/9 (2 translated, 5 unsupported) |
| `F201` | CAST function | 1/1 |
| `F221` | Explicit defaults | 0/1 (1 unsupported) |
| `F261` | CASE expression | 5/5 |
| `F311` | Schema definition statement | 3/6 (3 unsupported) |
| `F471` | Scalar subquery values | 1/1 |
| `F481` | Expanded NULL predicate | 0/1 (1 unsupported) |
| `T631` | IN predicate with one list element | 1/1 |

### Core exceptions

| Feature | Scope | Result | Driver obligation or gap |
|---|---|---|---|
| `E021-04` | CHARACTER_LENGTH function | Translated | `CHARACTER_LENGTH(x)` to `LENGTH(x)`. |
| `E021-06` | SUBSTRING function | Translated | `SUBSTRING(x FROM start FOR len)` to `SUBSTR(x, start, len)`. |
| `E021-09` | TRIM function | Translated | Standard `TRIM(...)` to `TRIM(value, characters)`. |
| `E021-11` | POSITION function | Translated | `POSITION(needle IN haystack)` to `INSTR(haystack, needle)`. |
| `E051-09` | Rename columns in the FROM clause | Unsupported | No column rename in the `FROM` clause. |
| `E061-07` | Quantified comparison predicate | Unsupported | No quantified `ANY`, `SOME`, or `ALL` comparison. |
| `E061-12` | Subqueries in quantified comparison predicate | Unsupported | No subquery form of quantified comparison. |
| `E071-01` | UNION DISTINCT table operator | Translated | `UNION DISTINCT` to `UNION`. |
| `E071-03` | EXCEPT DISTINCT table operator | Translated | `EXCEPT DISTINCT` to `EXCEPT`. |
| `E141-07` | Column defaults | Unsupported | Column defaults exist, but `DEFAULT` is not accepted as a value in `VALUES`. |
| `E141-08` | NOT NULL inferred on PRIMARY KEY | Unsupported | SQLite permits `NULL` in a non-`INTEGER` `PRIMARY KEY`. |
| `F031-03` | GRANT statement | Unsupported | No privilege system. |
| `F031-13` | DROP TABLE statement: RESTRICT clause | Unsupported | No `RESTRICT` clause on `DROP TABLE`. |
| `F031-16` | DROP VIEW statement: RESTRICT clause | Unsupported | No `RESTRICT` clause on `DROP VIEW`. |
| `F031-19` | REVOKE statement: RESTRICT clause | Unsupported | No privilege system or `RESTRICT` clause. |
| `F051-01` | DATE data type (including support of DATE literal) | Unsupported | No typed `DATE`; dates use text or numeric storage. |
| `F051-02` | TIME data type (including support of TIME literal) | Unsupported | No typed `TIME`; times use text or numeric storage. |
| `F051-03` | TIMESTAMP data type (including support of TIMESTAMP literal) | Unsupported | No typed `TIMESTAMP`; timestamps use text or numeric storage. |
| `F051-04` | Comparison predicate on DATE, TIME, and TIMESTAMP data types | Unsupported | No typed `DATE`, `TIME`, or `TIMESTAMP` comparison literals. |
| `F051-05` | Explicit CAST between datetime types and character string types | Unsupported | No explicit cast between datetime types and character strings. |
| `F051-07` | LOCALTIME | Translated | `LOCALTIME` to `CURRENT_TIME`. |
| `F051-08` | LOCALTIMESTAMP | Translated | `LOCALTIMESTAMP` to `CURRENT_TIMESTAMP`. |
| `F221` | Explicit defaults | Unsupported | `DEFAULT` is not accepted as a value in `VALUES`. |
| `F311-01` | CREATE SCHEMA | Unsupported | No `CREATE SCHEMA`; attached databases are not SQL schemas. |
| `F311-04` | CREATE VIEW: WITH CHECK OPTION | Unsupported | No `WITH CHECK OPTION` on views. |
| `F311-05` | GRANT statement | Unsupported | No privilege system. |
| `F481` | Expanded NULL predicate | Unsupported | No expanded `IS UNKNOWN` predicate. |

## High-value optional feature set

SQLite supports 31/55 optional probes (56.4%): 27 natively and 4 through transliteration. The 24
unsupported optional features are outside the SQL:2023 Common Profile and must be capability-gated
or rejected. SQLite is the limiting platform for several optional constructs, including grouping
sets, `ROLLUP`, `GROUPING()`, `LATERAL`, `FETCH ... WITH TIES`, `VALUES` derived tables,
`INTERSECT ALL`, `EXCEPT ALL`, multi-character `TRIM`, `GREATEST` and `LEAST`, `MERGE`, and
`UNIQUE NULLS NOT DISTINCT`.

| Feature | Standard form | SQLite 3.55.0 feature set | Driver obligation or gap |
|---|---|---|---|
| `CTE` | WITH common table expression | Native |  |
| `RECURSIVE_CTE` | WITH RECURSIVE common table expression | Native |  |
| `CTE_IN_SUBQUERY` | WITH in a subquery | Native |  |
| `WITH_DML` | WITH on UPDATE | Native |  |
| `WITH_INSERT` | WITH on INSERT | Native |  |
| `CTE_SEARCH_CYCLE` | WITH RECURSIVE SEARCH/CYCLE | Unsupported |  |
| `WINDOW_FUNCTION` | Window function with OVER | Native |  |
| `NAMED_WINDOW` | Named WINDOW clause | Native |  |
| `WINDOW_FRAME_ROWS` | Window ROWS frame | Native |  |
| `WINDOW_FRAME_RANGE` | Window RANGE frame | Native |  |
| `WINDOW_FRAME_GROUPS` | Window GROUPS frame | Native |  |
| `FILTER` | Aggregate FILTER clause | Native |  |
| `ROLLUP` | GROUP BY ROLLUP | Unsupported |  |
| `CUBE` | GROUP BY CUBE | Unsupported |  |
| `GROUPING_SETS` | GROUP BY GROUPING SETS | Unsupported |  |
| `GROUPING_FUNCTION` | GROUPING function | Unsupported |  |
| `LATERAL` | LATERAL derived table | Unsupported |  |
| `IS_DISTINCT_FROM` | IS [NOT] DISTINCT FROM | Native |  |
| `IS_TRUTH_VALUE` | IS [NOT] TRUE/FALSE/UNKNOWN | Native |  |
| `OFFSET_FETCH` | OFFSET n ROWS FETCH FIRST n ROWS ONLY | Translated | `OFFSET n ROWS FETCH FIRST m ROWS ONLY` to `LIMIT m OFFSET n`. |
| `FETCH_FIRST` | FETCH FIRST n ROWS ONLY | Translated | `FETCH FIRST n ROWS ONLY` to `LIMIT n`. |
| `OFFSET_ROWS` | OFFSET n ROWS | Translated | `OFFSET n ROWS` to `LIMIT -1 OFFSET n`. |
| `FETCH_WITH_TIES` | FETCH FIRST n ROWS WITH TIES | Unsupported |  |
| `NULLS_ORDERING` | ORDER BY ... NULLS FIRST/LAST | Native |  |
| `VALUES_DERIVED_TABLE` | VALUES as a derived table | Unsupported |  |
| `INTERSECT` | INTERSECT | Native |  |
| `INTERSECT_ALL` | INTERSECT ALL | Unsupported |  |
| `EXCEPT_ALL` | EXCEPT ALL | Unsupported |  |
| `FULL_OUTER_JOIN` | FULL OUTER JOIN | Native |  |
| `NATURAL_JOIN` | NATURAL JOIN | Native |  |
| `JOIN_USING` | JOIN ... USING | Native |  |
| `MERGE` | MERGE statement | Unsupported |  |
| `RETURNING` | INSERT ... RETURNING | Native |  |
| `INSERT_DEFAULT_VALUES` | INSERT ... DEFAULT VALUES | Native |  |
| `MULTI_ROW_VALUES` | Multi-row INSERT VALUES | Native |  |
| `INSERT_SELECT` | INSERT ... SELECT | Native |  |
| `ROW_VALUE_ASSIGNMENT` | UPDATE row-value assignment | Native |  |
| `ROW_CONSTRUCTOR` | Row-value constructor comparison | Native |  |
| `TRIM_MULTI_CHAR` | Multi-character TRIM | Unsupported |  |
| `GREATEST_LEAST` | GREATEST and LEAST | Unsupported |  |
| `ANY_VALUE` | ANY_VALUE | Unsupported |  |
| `UNIQUE_NULLS_NOT_DISTINCT` | UNIQUE NULLS NOT DISTINCT | Unsupported |  |
| `UNDERSCORE_NUMERIC` | Underscores in numeric literals | Native |  |
| `UNICODE_STRING_LITERAL` | Unicode escape string literal U& | Unsupported |  |
| `BOOLEAN_LITERAL` | Boolean literals TRUE and FALSE | Native |  |
| `SIMILAR_TO` | SIMILAR TO predicate | Unsupported |  |
| `TABLE_STATEMENT` | TABLE statement | Unsupported |  |
| `FETCH_PERCENT` | FETCH FIRST n PERCENT ROWS ONLY | Unsupported |  |
| `COLLATE_CLAUSE` | COLLATE clause | Native |  |
| `AT_TIME_ZONE` | AT TIME ZONE | Unsupported |  |
| `OVERLAY` | OVERLAY function | Unsupported |  |
| `JSON_VALUE` | SQL/JSON JSON_VALUE | Unsupported |  |
| `JSON_OBJECT` | SQL/JSON JSON_OBJECT | Translated | `JSON_OBJECT(k VALUE v)` to `JSON_OBJECT(k, v)`. |
| `MATCH_RECOGNIZE` | MATCH_RECOGNIZE | Unsupported |  |
| `SQL_PSM_BLOCK` | SQL/PSM BEGIN ATOMIC block | Unsupported |  |

## Driver obligations

- Emit `LENGTH`, `SUBSTR`, `TRIM(value, characters)`, and `INSTR` in place of the standard
  `CHARACTER_LENGTH`, `SUBSTRING ... FROM ... FOR`, extended `TRIM`, and `POSITION` spellings.
- Emit `UNION` and `EXCEPT` for `UNION DISTINCT` and `EXCEPT DISTINCT`.
- Emit `CURRENT_TIME` and `CURRENT_TIMESTAMP` for `LOCALTIME` and `LOCALTIMESTAMP`.
- Lower standard `OFFSET ... FETCH` forms to `LIMIT` and `OFFSET`, using `LIMIT -1 OFFSET n` for
  an offset without a limit.
- Emit the dialect `JSON_OBJECT(k, v)` form for SQL/JSON `JSON_OBJECT`.
- Enable `PRAGMA foreign_keys=ON` on connections when foreign-key enforcement is required; the
  probe harness enabled it.
- Treat type names through SQLite affinity rules; typed datetime literals and casts are not
  available.

## Related documents

- [SQL:2023 baseline and reasoning](../sql-2023-baseline.md)
- [Architecture](../architecture.md)
