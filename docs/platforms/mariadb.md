# MariaDB Platform Support

Status: R&D support snapshot, 2026-12-27
Future home: `phpdb-mysql` driver package, MariaDB capability flavor
Baseline: [SQL:2023 Common Profile](../sql-2023-baseline.md)

## Versions

MariaDB 10.11 LTS was released on 2023-02-16 and is the oldest current MariaDB LTS. Its community
support ends 2028-02-16; 10.11.20 was tested.

MariaDB 12.3 LTS was released on 2026-05-28 and is the newest current MariaDB LTS. Its community
support ends 2029-06-12; 12.3.4 was tested.

MariaDB 11.4 and 11.8 are also current LTS releases but were not separately probed. MariaDB does
not publish a numeric SQL:2023 Core conformance percentage; the figures below are measured probes.

## Summary

| Metric | MariaDB 10.11.20 | MariaDB 12.3.4 |
|---|---|---|
| SQL:2023 Core client-language subset (118) | 113 native + 2 translated = 115/118 (97.5%); 3 unsupported | 113 native + 2 translated = 115/118 (97.5%); 3 unsupported |
| High-value optional set (55) | 26 native + 5 translated = 31/55 (56.4%); 24 unsupported | 28 native + 5 translated = 33/55 (60.0%); 22 unsupported |
| SQL:2023 Common Profile | 98/98 Core features and 22/22 optional features supported | 98/98 Core features and 22/22 optional features supported |

## SQL:2023 Core, client-language subset

The Core probe set is the 118 client-language feature identifiers from the SQL:2023 Core
conformance list. `Native` means standard SQL executed; `Translated` means a deterministic dialect
rewrite executed; `Unsupported` means neither executed.

Both MariaDB versions returned identical results on all 118 Core client-language probes. All 118
are supported natively except two standard spellings that require deterministic driver rewrites
and three features with no equivalent.



| Group | Scope | Supported |
|---|---|---|
| `E011` | Numeric data types | 7/7 |
| `E021` | Character data types | 13/13 (1 translated) |
| `E031` | Identifiers | 4/4 (1 translated) |
| `E051` | Basic query specification | 8/9 (1 unsupported) |
| `E061` | Basic predicates and search conditions | 14/14 |
| `E071` | Basic query expressions | 6/6 |
| `E091` | Set functions | 8/8 |
| `E101` | Basic data manipulation | 4/4 |
| `E111` | Single row SELECT statement | 1/1 |
| `E131` | Null value support (nulls in lieu of values) | 1/1 |
| `E141` | Basic integrity constraints | 8/9 (1 unsupported) |
| `E161` | SQL comments using leading double minus | 1/1 |
| `F031` | Basic schema manipulation | 7/8 (1 unsupported) |
| `F041` | Basic joined table | 8/8 |
| `F051` | Basic date and time | 9/9 |
| `F201` | CAST function | 1/1 |
| `F221` | Explicit defaults | 1/1 |
| `F261` | CASE expression | 5/5 |
| `F311` | Schema definition statement | 6/6 |
| `F471` | Scalar subquery values | 1/1 |
| `F481` | Expanded NULL predicate | 1/1 |
| `T631` | IN predicate with one list element | 1/1 |

### Core exceptions

| Feature | Scope | Result | Driver obligation or gap |
|---|---|---|---|
| `E021-07` | Character concatenation | Translated | The SQL concatenation operator is logical OR by default. Emit `CONCAT(a, b)`. |
| `E031-01` | Delimited identifiers | Translated | Double-quoted identifiers are string literals by default. Emit backticks. |
| `E051-09` | Rename columns in the FROM clause | Unsupported | No column rename in the `FROM` clause. |
| `E141-10` | Names in a foreign key can be specified in any order | Unsupported | Foreign-key column order must match the referenced unique-key order. |
| `F031-19` | REVOKE statement: RESTRICT clause | Unsupported | `REVOKE ... RESTRICT` syntax is not accepted. |

## High-value optional feature set

MariaDB 10.11 supports 31/55 optional probes (56.4%) and MariaDB 12.3 supports 33/55 (60.0%). The
difference is two features added in 12.3: `WITH` on `UPDATE` and `VALUES` as a derived table. The
remaining unsupported features are outside the SQL:2023 Common Profile and must be capability-gated
or rejected.

| Feature | Standard form | MariaDB 10.11.20 | MariaDB 12.3.4 | Driver obligation or gap |
|---|---|---|---|---|
| `CTE` | WITH common table expression | Native | Native |  |
| `RECURSIVE_CTE` | WITH RECURSIVE common table expression | Native | Native |  |
| `CTE_IN_SUBQUERY` | WITH in a subquery | Native | Native |  |
| `WITH_DML` | WITH on UPDATE | Unsupported | Native | Added in MariaDB 12.3; MariaDB 10.11 lacks `WITH` on `UPDATE`. |
| `WITH_INSERT` | WITH on INSERT | Translated | Translated | Standard `WITH ... INSERT` to `INSERT ... WITH ... SELECT`. |
| `CTE_SEARCH_CYCLE` | WITH RECURSIVE SEARCH/CYCLE | Unsupported | Unsupported |  |
| `WINDOW_FUNCTION` | Window function with OVER | Native | Native |  |
| `NAMED_WINDOW` | Named WINDOW clause | Native | Native |  |
| `WINDOW_FRAME_ROWS` | Window ROWS frame | Native | Native |  |
| `WINDOW_FRAME_RANGE` | Window RANGE frame | Native | Native |  |
| `WINDOW_FRAME_GROUPS` | Window GROUPS frame | Unsupported | Unsupported |  |
| `FILTER` | Aggregate FILTER clause | Unsupported | Unsupported |  |
| `ROLLUP` | GROUP BY ROLLUP | Translated | Translated | `GROUP BY ROLLUP (a, b)` to `GROUP BY a, b WITH ROLLUP`. |
| `CUBE` | GROUP BY CUBE | Unsupported | Unsupported |  |
| `GROUPING_SETS` | GROUP BY GROUPING SETS | Unsupported | Unsupported |  |
| `GROUPING_FUNCTION` | GROUPING function | Unsupported | Unsupported |  |
| `LATERAL` | LATERAL derived table | Unsupported | Unsupported |  |
| `IS_DISTINCT_FROM` | IS [NOT] DISTINCT FROM | Translated | Translated | `IS [NOT] DISTINCT FROM` to `<=>` / `NOT (... <=> ...)`. |
| `IS_TRUTH_VALUE` | IS [NOT] TRUE/FALSE/UNKNOWN | Native | Native |  |
| `OFFSET_FETCH` | OFFSET n ROWS FETCH FIRST n ROWS ONLY | Native | Native |  |
| `FETCH_FIRST` | FETCH FIRST n ROWS ONLY | Native | Native |  |
| `OFFSET_ROWS` | OFFSET n ROWS | Native | Native |  |
| `FETCH_WITH_TIES` | FETCH FIRST n ROWS WITH TIES | Native | Native |  |
| `NULLS_ORDERING` | ORDER BY ... NULLS FIRST/LAST | Unsupported | Unsupported |  |
| `VALUES_DERIVED_TABLE` | VALUES as a derived table | Unsupported | Native | Added in MariaDB 12.3; MariaDB 10.11 cannot use `VALUES` as a derived table. |
| `INTERSECT` | INTERSECT | Native | Native |  |
| `INTERSECT_ALL` | INTERSECT ALL | Native | Native |  |
| `EXCEPT_ALL` | EXCEPT ALL | Native | Native |  |
| `FULL_OUTER_JOIN` | FULL OUTER JOIN | Unsupported | Unsupported |  |
| `NATURAL_JOIN` | NATURAL JOIN | Native | Native |  |
| `JOIN_USING` | JOIN ... USING | Native | Native |  |
| `MERGE` | MERGE statement | Unsupported | Unsupported |  |
| `RETURNING` | INSERT ... RETURNING | Native | Native |  |
| `INSERT_DEFAULT_VALUES` | INSERT ... DEFAULT VALUES | Translated | Translated | `INSERT INTO t DEFAULT VALUES` to `INSERT INTO t () VALUES ()`. |
| `MULTI_ROW_VALUES` | Multi-row INSERT VALUES | Native | Native |  |
| `INSERT_SELECT` | INSERT ... SELECT | Native | Native |  |
| `ROW_VALUE_ASSIGNMENT` | UPDATE row-value assignment | Unsupported | Unsupported |  |
| `ROW_CONSTRUCTOR` | Row-value constructor comparison | Native | Native |  |
| `TRIM_MULTI_CHAR` | Multi-character TRIM | Native | Native |  |
| `GREATEST_LEAST` | GREATEST and LEAST | Native | Native |  |
| `ANY_VALUE` | ANY_VALUE | Unsupported | Unsupported |  |
| `UNIQUE_NULLS_NOT_DISTINCT` | UNIQUE NULLS NOT DISTINCT | Unsupported | Unsupported |  |
| `UNDERSCORE_NUMERIC` | Underscores in numeric literals | Unsupported | Unsupported |  |
| `UNICODE_STRING_LITERAL` | Unicode escape string literal U& | Unsupported | Unsupported |  |
| `BOOLEAN_LITERAL` | Boolean literals TRUE and FALSE | Native | Native |  |
| `SIMILAR_TO` | SIMILAR TO predicate | Unsupported | Unsupported |  |
| `TABLE_STATEMENT` | TABLE statement | Unsupported | Unsupported |  |
| `FETCH_PERCENT` | FETCH FIRST n PERCENT ROWS ONLY | Unsupported | Unsupported |  |
| `COLLATE_CLAUSE` | COLLATE clause | Native | Native |  |
| `AT_TIME_ZONE` | AT TIME ZONE | Unsupported | Unsupported |  |
| `OVERLAY` | OVERLAY function | Unsupported | Unsupported |  |
| `JSON_VALUE` | SQL/JSON JSON_VALUE | Native | Native |  |
| `JSON_OBJECT` | SQL/JSON JSON_OBJECT | Translated | Translated | `JSON_OBJECT(k VALUE v)` to `JSON_OBJECT(k, v)`. |
| `MATCH_RECOGNIZE` | MATCH_RECOGNIZE | Unsupported | Unsupported |  |
| `SQL_PSM_BLOCK` | SQL/PSM BEGIN ATOMIC block | Unsupported | Unsupported |  |

## Driver obligations

- Emit backticks for identifiers rather than relying on `ANSI_QUOTES`.
- Emit `CONCAT(a, b)` for character concatenation rather than relying on `PIPES_AS_CONCAT`.
- Place `WITH` after `INSERT INTO ...` for `INSERT ... SELECT` with a CTE.
- Rewrite `GROUP BY ROLLUP (a, b)` to `GROUP BY a, b WITH ROLLUP`.
- Emit `<=>` for `IS DISTINCT FROM` and negate it for `IS NOT DISTINCT FROM`.
- Emit `INSERT INTO t () VALUES ()` for `INSERT ... DEFAULT VALUES`.
- Emit the dialect `JSON_OBJECT(k, v)` form for SQL/JSON `JSON_OBJECT`.
- Select MariaDB behavior from the version string as a capability flavor of `phpdb-mysql`.
- Treat `WITH` on `UPDATE` and `VALUES` derived tables as MariaDB 12.3 capabilities, not 10.11
  capabilities.

## Related documents

- [SQL:2023 baseline and reasoning](../sql-2023-baseline.md)
- [Architecture](../architecture.md)
