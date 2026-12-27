# MySQL Platform Support

Status: R&D support snapshot, 2026-12-27
Future home: `phpdb-mysql` driver package
Baseline: [SQL:2023 Common Profile](../sql-2023-baseline.md)

## Versions

MySQL 8.4 LTS was released on 2024-04-30. Premier support ends 2029-04-30 and extended support ends
2032-04-30; 8.4.13 is the latest release in the line (2026-09-30).

MySQL 9.7 LTS was released on 2026-04-21. Premier support ends 2031-04-30 and extended support ends
2034-04-30; 9.7.4 is the latest release in the line (2026-10-20).

MySQL 26.10 is an Innovation release and is not part of this baseline. MySQL does not publish a
numeric SQL:2023 Core conformance percentage; the figures below are measured probes.

## Summary

| Metric | MySQL 8.4.13 | MySQL 9.7.4 |
|---|---|---|
| SQL:2023 Core client-language subset (118) | 113 native + 2 translated = 115/118 (97.5%); 3 unsupported | 113 native + 2 translated = 115/118 (97.5%); 3 unsupported |
| High-value optional set (55) | 27 native + 7 translated = 34/55 (61.8%); 21 unsupported | 27 native + 7 translated = 34/55 (61.8%); 21 unsupported |
| SQL:2023 Common Profile | 98/98 Core features and 22/22 optional features supported | 98/98 Core features and 22/22 optional features supported |

## SQL:2023 Core, client-language subset

The Core probe set is the 118 client-language feature identifiers from the SQL:2023 Core
conformance list. `Native` means standard SQL executed; `Translated` means a deterministic dialect
rewrite executed; `Unsupported` means neither executed.

Both MySQL versions returned identical results on every probe. All 118 Core client-language
features are supported natively except two standard spellings that require deterministic driver
rewrites and three features with no equivalent.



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

Both MySQL versions returned identical results on all 55 optional probes. The 21 unsupported
features are outside the SQL:2023 Common Profile and must be capability-gated or rejected.

| Feature | Standard form | MySQL 8.4.13 | MySQL 9.7.4 | Driver obligation or gap |
|---|---|---|---|---|
| `CTE` | WITH common table expression | Native | Native |  |
| `RECURSIVE_CTE` | WITH RECURSIVE common table expression | Native | Native |  |
| `CTE_IN_SUBQUERY` | WITH in a subquery | Native | Native |  |
| `WITH_DML` | WITH on UPDATE | Native | Native |  |
| `WITH_INSERT` | WITH on INSERT | Translated | Translated | Standard `WITH ... INSERT` to `INSERT ... WITH ... SELECT`. |
| `CTE_SEARCH_CYCLE` | WITH RECURSIVE SEARCH/CYCLE | Unsupported | Unsupported |  |
| `WINDOW_FUNCTION` | Window function with OVER | Native | Native |  |
| `NAMED_WINDOW` | Named WINDOW clause | Native | Native |  |
| `WINDOW_FRAME_ROWS` | Window ROWS frame | Native | Native |  |
| `WINDOW_FRAME_RANGE` | Window RANGE frame | Native | Native |  |
| `WINDOW_FRAME_GROUPS` | Window GROUPS frame | Unsupported | Unsupported |  |
| `FILTER` | Aggregate FILTER clause | Unsupported | Unsupported |  |
| `ROLLUP` | GROUP BY ROLLUP | Native | Native |  |
| `CUBE` | GROUP BY CUBE | Unsupported | Unsupported |  |
| `GROUPING_SETS` | GROUP BY GROUPING SETS | Unsupported | Unsupported |  |
| `GROUPING_FUNCTION` | GROUPING function | Native | Native |  |
| `LATERAL` | LATERAL derived table | Native | Native |  |
| `IS_DISTINCT_FROM` | IS [NOT] DISTINCT FROM | Translated | Translated | `IS [NOT] DISTINCT FROM` to `<=>` / `NOT (... <=> ...)`. |
| `IS_TRUTH_VALUE` | IS [NOT] TRUE/FALSE/UNKNOWN | Native | Native |  |
| `OFFSET_FETCH` | OFFSET n ROWS FETCH FIRST n ROWS ONLY | Translated | Translated | `OFFSET n ROWS FETCH FIRST m ROWS ONLY` to `LIMIT m OFFSET n`. |
| `FETCH_FIRST` | FETCH FIRST n ROWS ONLY | Translated | Translated | `FETCH FIRST n ROWS ONLY` to `LIMIT n`. |
| `OFFSET_ROWS` | OFFSET n ROWS | Translated | Translated | `OFFSET n ROWS` to `LIMIT 18446744073709551615 OFFSET n`. |
| `FETCH_WITH_TIES` | FETCH FIRST n ROWS WITH TIES | Unsupported | Unsupported |  |
| `NULLS_ORDERING` | ORDER BY ... NULLS FIRST/LAST | Unsupported | Unsupported |  |
| `VALUES_DERIVED_TABLE` | VALUES as a derived table | Unsupported | Unsupported |  |
| `INTERSECT` | INTERSECT | Native | Native |  |
| `INTERSECT_ALL` | INTERSECT ALL | Native | Native |  |
| `EXCEPT_ALL` | EXCEPT ALL | Native | Native |  |
| `FULL_OUTER_JOIN` | FULL OUTER JOIN | Unsupported | Unsupported |  |
| `NATURAL_JOIN` | NATURAL JOIN | Native | Native |  |
| `JOIN_USING` | JOIN ... USING | Native | Native |  |
| `MERGE` | MERGE statement | Unsupported | Unsupported |  |
| `RETURNING` | INSERT ... RETURNING | Unsupported | Unsupported |  |
| `INSERT_DEFAULT_VALUES` | INSERT ... DEFAULT VALUES | Translated | Translated | `INSERT INTO t DEFAULT VALUES` to `INSERT INTO t () VALUES ()`. |
| `MULTI_ROW_VALUES` | Multi-row INSERT VALUES | Native | Native |  |
| `INSERT_SELECT` | INSERT ... SELECT | Native | Native |  |
| `ROW_VALUE_ASSIGNMENT` | UPDATE row-value assignment | Unsupported | Unsupported |  |
| `ROW_CONSTRUCTOR` | Row-value constructor comparison | Native | Native |  |
| `TRIM_MULTI_CHAR` | Multi-character TRIM | Native | Native |  |
| `GREATEST_LEAST` | GREATEST and LEAST | Native | Native |  |
| `ANY_VALUE` | ANY_VALUE | Native | Native |  |
| `UNIQUE_NULLS_NOT_DISTINCT` | UNIQUE NULLS NOT DISTINCT | Unsupported | Unsupported |  |
| `UNDERSCORE_NUMERIC` | Underscores in numeric literals | Unsupported | Unsupported |  |
| `UNICODE_STRING_LITERAL` | Unicode escape string literal U& | Unsupported | Unsupported |  |
| `BOOLEAN_LITERAL` | Boolean literals TRUE and FALSE | Native | Native |  |
| `SIMILAR_TO` | SIMILAR TO predicate | Unsupported | Unsupported |  |
| `TABLE_STATEMENT` | TABLE statement | Native | Native |  |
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
- Lower standard `OFFSET ... FETCH` forms to MySQL `LIMIT` and `OFFSET` clauses.
- Place `WITH` after `INSERT INTO ...` for `INSERT ... SELECT` with a CTE.
- Emit `<=>` for `IS DISTINCT FROM` and negate it for `IS NOT DISTINCT FROM`.
- Emit `INSERT INTO t () VALUES ()` for `INSERT ... DEFAULT VALUES`.
- Emit the dialect `JSON_OBJECT(k, v)` form for SQL/JSON `JSON_OBJECT`.
- Keep `sql_mode` out of the capability decision: output is deterministic and does not depend on
  session modes.

## Related documents

- [SQL:2023 baseline and reasoning](../sql-2023-baseline.md)
- [Architecture](../architecture.md)
