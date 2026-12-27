# PostgreSQL Platform Support

Status: R&D support snapshot, 2026-12-27
Future home: `phpdb-pgsql` driver package
Baseline: [SQL:2023 Common Profile](../sql-2023-baseline.md)

## Versions

PostgreSQL does not label releases as LTS; each major receives five years of support. PostgreSQL 15
was released on 2022-10-13 and is the oldest supported major, with end of life on 2027-11-11;
15.20 was tested. PostgreSQL 19 was released on 2026-11-19, is the newest major, and has end of
life on 2031-11-19; 19.0 was tested. PostgreSQL 16, 17, and 18 are also supported but were not
separately probed.

PostgreSQL 19 documentation states that PostgreSQL conforms to at least 170 of the 177 mandatory
features required for full SQL:2023 Core conformance (96.0%). The client-language probes below are
a subset of that claim.

## Summary

| Metric | PostgreSQL 15.20 | PostgreSQL 19.0 |
|---|---|---|
| SQL:2023 Core client-language subset (118) | 118 native + 0 translated = 118/118 (100.0%); 0 unsupported | 118 native + 0 translated = 118/118 (100.0%); 0 unsupported |
| High-value optional set (55) | 48 native + 0 translated = 48/55 (87.3%); 7 unsupported | 52 native + 0 translated = 52/55 (94.5%); 3 unsupported |
| SQL:2023 Common Profile | 98/98 Core features and 22/22 optional features supported | 98/98 Core features and 22/22 optional features supported |

## SQL:2023 Core, client-language subset

The Core probe set is the 118 client-language feature identifiers from the SQL:2023 Core
conformance list. `Native` means standard SQL executed; `Translated` means a deterministic dialect
rewrite executed; `Unsupported` means neither executed.

Both PostgreSQL versions executed all 118 Core client-language probes as standard SQL with no
translation or rejection.



| Group | Scope | Supported |
|---|---|---|
| `E011` | Numeric data types | 7/7 |
| `E021` | Character data types | 13/13 |
| `E031` | Identifiers | 4/4 |
| `E051` | Basic query specification | 9/9 |
| `E061` | Basic predicates and search conditions | 14/14 |
| `E071` | Basic query expressions | 6/6 |
| `E091` | Set functions | 8/8 |
| `E101` | Basic data manipulation | 4/4 |
| `E111` | Single row SELECT statement | 1/1 |
| `E131` | Null value support (nulls in lieu of values) | 1/1 |
| `E141` | Basic integrity constraints | 9/9 |
| `E161` | SQL comments using leading double minus | 1/1 |
| `F031` | Basic schema manipulation | 8/8 |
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

All 118 probes executed as standard SQL. No driver translation or rejection was required.

## High-value optional feature set

PostgreSQL 19 supports 52/55 optional probes (94.5%). PostgreSQL 15 supports 48/55 (87.3%); it
lacks `ANY_VALUE`, underscore numeric literals, `JSON_VALUE`, and standard-form `JSON_OBJECT`,
which are available in PostgreSQL 19. Both versions reject only `FETCH ... PERCENT`,
`MATCH_RECOGNIZE`, and SQL/PSM blocks in this set.

| Feature | Standard form | PostgreSQL 15.20 | PostgreSQL 19.0 | Driver obligation or gap |
|---|---|---|---|---|
| `CTE` | WITH common table expression | Native | Native |  |
| `RECURSIVE_CTE` | WITH RECURSIVE common table expression | Native | Native |  |
| `CTE_IN_SUBQUERY` | WITH in a subquery | Native | Native |  |
| `WITH_DML` | WITH on UPDATE | Native | Native |  |
| `WITH_INSERT` | WITH on INSERT | Native | Native |  |
| `CTE_SEARCH_CYCLE` | WITH RECURSIVE SEARCH/CYCLE | Native | Native |  |
| `WINDOW_FUNCTION` | Window function with OVER | Native | Native |  |
| `NAMED_WINDOW` | Named WINDOW clause | Native | Native |  |
| `WINDOW_FRAME_ROWS` | Window ROWS frame | Native | Native |  |
| `WINDOW_FRAME_RANGE` | Window RANGE frame | Native | Native |  |
| `WINDOW_FRAME_GROUPS` | Window GROUPS frame | Native | Native |  |
| `FILTER` | Aggregate FILTER clause | Native | Native |  |
| `ROLLUP` | GROUP BY ROLLUP | Native | Native |  |
| `CUBE` | GROUP BY CUBE | Native | Native |  |
| `GROUPING_SETS` | GROUP BY GROUPING SETS | Native | Native |  |
| `GROUPING_FUNCTION` | GROUPING function | Native | Native |  |
| `LATERAL` | LATERAL derived table | Native | Native |  |
| `IS_DISTINCT_FROM` | IS [NOT] DISTINCT FROM | Native | Native |  |
| `IS_TRUTH_VALUE` | IS [NOT] TRUE/FALSE/UNKNOWN | Native | Native |  |
| `OFFSET_FETCH` | OFFSET n ROWS FETCH FIRST n ROWS ONLY | Native | Native |  |
| `FETCH_FIRST` | FETCH FIRST n ROWS ONLY | Native | Native |  |
| `OFFSET_ROWS` | OFFSET n ROWS | Native | Native |  |
| `FETCH_WITH_TIES` | FETCH FIRST n ROWS WITH TIES | Native | Native |  |
| `NULLS_ORDERING` | ORDER BY ... NULLS FIRST/LAST | Native | Native |  |
| `VALUES_DERIVED_TABLE` | VALUES as a derived table | Native | Native |  |
| `INTERSECT` | INTERSECT | Native | Native |  |
| `INTERSECT_ALL` | INTERSECT ALL | Native | Native |  |
| `EXCEPT_ALL` | EXCEPT ALL | Native | Native |  |
| `FULL_OUTER_JOIN` | FULL OUTER JOIN | Native | Native |  |
| `NATURAL_JOIN` | NATURAL JOIN | Native | Native |  |
| `JOIN_USING` | JOIN ... USING | Native | Native |  |
| `MERGE` | MERGE statement | Native | Native |  |
| `RETURNING` | INSERT ... RETURNING | Native | Native |  |
| `INSERT_DEFAULT_VALUES` | INSERT ... DEFAULT VALUES | Native | Native |  |
| `MULTI_ROW_VALUES` | Multi-row INSERT VALUES | Native | Native |  |
| `INSERT_SELECT` | INSERT ... SELECT | Native | Native |  |
| `ROW_VALUE_ASSIGNMENT` | UPDATE row-value assignment | Native | Native |  |
| `ROW_CONSTRUCTOR` | Row-value constructor comparison | Native | Native |  |
| `TRIM_MULTI_CHAR` | Multi-character TRIM | Native | Native |  |
| `GREATEST_LEAST` | GREATEST and LEAST | Native | Native |  |
| `ANY_VALUE` | ANY_VALUE | Unsupported | Native | Added after PostgreSQL 15; supported in PostgreSQL 19. |
| `UNIQUE_NULLS_NOT_DISTINCT` | UNIQUE NULLS NOT DISTINCT | Native | Native |  |
| `UNDERSCORE_NUMERIC` | Underscores in numeric literals | Unsupported | Native | Added after PostgreSQL 15; supported in PostgreSQL 19. |
| `UNICODE_STRING_LITERAL` | Unicode escape string literal U& | Native | Native |  |
| `BOOLEAN_LITERAL` | Boolean literals TRUE and FALSE | Native | Native |  |
| `SIMILAR_TO` | SIMILAR TO predicate | Native | Native |  |
| `TABLE_STATEMENT` | TABLE statement | Native | Native |  |
| `FETCH_PERCENT` | FETCH FIRST n PERCENT ROWS ONLY | Unsupported | Unsupported | Not implemented by PostgreSQL 15 or 19. |
| `COLLATE_CLAUSE` | COLLATE clause | Native | Native |  |
| `AT_TIME_ZONE` | AT TIME ZONE | Native | Native |  |
| `OVERLAY` | OVERLAY function | Native | Native |  |
| `JSON_VALUE` | SQL/JSON JSON_VALUE | Unsupported | Native | Added after PostgreSQL 15; supported in PostgreSQL 19. |
| `JSON_OBJECT` | SQL/JSON JSON_OBJECT | Unsupported | Native | Added after PostgreSQL 15; supported in PostgreSQL 19. |
| `MATCH_RECOGNIZE` | MATCH_RECOGNIZE | Unsupported | Unsupported | Not implemented by PostgreSQL 15 or 19. |
| `SQL_PSM_BLOCK` | SQL/PSM BEGIN ATOMIC block | Unsupported | Unsupported | Not implemented by PostgreSQL 15 or 19. |

## Driver obligations

- The probed client-language surface needs no deterministic dialect rewrite; standard syntax runs
  natively.
- Keep the four features added after PostgreSQL 15 capability-gated on the detected server version.
- Use `$1` positional placeholder output per the architecture contract; the probe harness did not
  measure placeholder protocol behavior.

## Related documents

- [SQL:2023 baseline and reasoning](../sql-2023-baseline.md)
- [Architecture](../architecture.md)
