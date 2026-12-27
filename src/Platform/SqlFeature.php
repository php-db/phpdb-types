<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

/**
 * SQL feature identifiers for the capability model.
 *
 * `CORE` is the aggregate marker for the 98 common Core client-language features of the SQL:2023
 * Common Profile. `isBaseline()` identifies every mandatory Common Profile feature, including the
 * 22 optional-profile features. Every other case is a capability-gated feature outside the
 * profile.
 *
 * @api
 * @mago-expect lint:too-many-enum-cases
 */
enum SqlFeature: string
{
    case CORE = 'CORE';

    case CTE_IN_SUBQUERY = 'CTE_IN_SUBQUERY';

    case WITH_INSERT = 'WITH_INSERT';

    case WINDOW_FRAME_ROWS = 'WINDOW_FRAME_ROWS';

    case WINDOW_FRAME_RANGE = 'WINDOW_FRAME_RANGE';

    case FETCH_FIRST = 'FETCH_FIRST';

    case OFFSET_ROWS = 'OFFSET_ROWS';

    case INTERSECT = 'INTERSECT';

    case NATURAL_JOIN = 'NATURAL_JOIN';

    case JOIN_USING = 'JOIN_USING';

    case INSERT_SELECT = 'INSERT_SELECT';

    case F292 = 'F292';

    case F868 = 'F868';

    case T054 = 'T054';

    case T055 = 'T055';

    case T056 = 'T056';

    case T081 = 'T081';

    case T133 = 'T133';

    case T626 = 'T626';

    case T662 = 'T662';

    case T801 = 'T801';

    case T802 = 'T802';

    case T803 = 'T803';

    case T811 = 'T811';

    case T812 = 'T812';

    case T813 = 'T813';

    case T814 = 'T814';

    case T860 = 'T860';

    case T861 = 'T861';

    case T862 = 'T862';

    case T863 = 'T863';

    case T864 = 'T864';

    case T879 = 'T879';

    case T880 = 'T880';

    case T881 = 'T881';

    case T882 = 'T882';

    case MERGE = 'MERGE';

    case PROPERTY_GRAPH = 'PROPERTY_GRAPH';

    case CTE = 'CTE';

    case RECURSIVE_CTE = 'RECURSIVE_CTE';

    case CTE_SEARCH_CYCLE = 'CTE_SEARCH_CYCLE';

    case LATERAL = 'LATERAL';

    case GROUPING_SETS = 'GROUPING_SETS';

    case CUBE = 'CUBE';

    case ROLLUP = 'ROLLUP';

    case WINDOW_FUNCTION = 'WINDOW_FUNCTION';

    case NAMED_WINDOW = 'NAMED_WINDOW';

    case WINDOW_FRAME_GROUPS = 'WINDOW_FRAME_GROUPS';

    case FILTER = 'FILTER';

    case IS_DISTINCT_FROM = 'IS_DISTINCT_FROM';

    case IS_TRUTH_VALUE = 'IS_TRUTH_VALUE';

    case OVERLAY = 'OVERLAY';

    case EXTENDED_TRIM = 'EXTENDED_TRIM';

    case GROUPING_FUNCTION = 'GROUPING_FUNCTION';

    case ROW_CONSTRUCTOR = 'ROW_CONSTRUCTOR';

    case QUANTIFIED_SUBQUERY = 'QUANTIFIED_SUBQUERY';

    case COLLATE_CLAUSE = 'COLLATE_CLAUSE';

    case AT_TIME_ZONE = 'AT_TIME_ZONE';

    case NULLS_ORDERING = 'NULLS_ORDERING';

    case OFFSET_FETCH = 'OFFSET_FETCH';

    case FETCH_WITH_TIES = 'FETCH_WITH_TIES';

    case VALUES_DERIVED_TABLE = 'VALUES_DERIVED_TABLE';

    case UNICODE_STRING_LITERAL = 'UNICODE_STRING_LITERAL';

    case BOOLEAN_LITERAL = 'BOOLEAN_LITERAL';

    case MULTI_ROW_VALUES = 'MULTI_ROW_VALUES';

    case INSERT_DEFAULT_VALUES = 'INSERT_DEFAULT_VALUES';

    case ROW_VALUE_ASSIGNMENT = 'ROW_VALUE_ASSIGNMENT';

    case WITH_DML = 'WITH_DML';

    case SQL_JSON = 'SQL_JSON';

    case MATCH_RECOGNIZE = 'MATCH_RECOGNIZE';

    case SIMILAR_TO = 'SIMILAR_TO';

    case TABLE_STATEMENT = 'TABLE_STATEMENT';

    case FETCH_PERCENT = 'FETCH_PERCENT';

    case SQL_PSM = 'SQL_PSM';

    case INTERSECT_ALL = 'INTERSECT_ALL';

    case EXCEPT_ALL = 'EXCEPT_ALL';

    case FULL_OUTER_JOIN = 'FULL_OUTER_JOIN';

    case RETURNING = 'RETURNING';

    case JSON_VALUE = 'JSON_VALUE';

    case JSON_OBJECT = 'JSON_OBJECT';

    case E051_09 = 'E051-09';

    case E061_07 = 'E061-07';

    case E061_12 = 'E061-12';

    case E141_07 = 'E141-07';

    case E141_08 = 'E141-08';

    case E141_10 = 'E141-10';

    case F031_03 = 'F031-03';

    case F031_13 = 'F031-13';

    case F031_16 = 'F031-16';

    case F031_19 = 'F031-19';

    case F051_01 = 'F051-01';

    case F051_02 = 'F051-02';

    case F051_03 = 'F051-03';

    case F051_04 = 'F051-04';

    case F051_05 = 'F051-05';

    case F221 = 'F221';

    case F311_01 = 'F311-01';

    case F311_04 = 'F311-04';

    case F311_05 = 'F311-05';

    case F481 = 'F481';

    public function isBaseline(): bool
    {
        return match ($this) {
            self::CORE,
            self::CTE,
            self::RECURSIVE_CTE,
            self::CTE_IN_SUBQUERY,
            self::WITH_INSERT,
            self::WINDOW_FUNCTION,
            self::NAMED_WINDOW,
            self::WINDOW_FRAME_ROWS,
            self::WINDOW_FRAME_RANGE,
            self::IS_DISTINCT_FROM,
            self::IS_TRUTH_VALUE,
            self::BOOLEAN_LITERAL,
            self::COLLATE_CLAUSE,
            self::OFFSET_FETCH,
            self::FETCH_FIRST,
            self::OFFSET_ROWS,
            self::INTERSECT,
            self::NATURAL_JOIN,
            self::JOIN_USING,
            self::INSERT_DEFAULT_VALUES,
            self::MULTI_ROW_VALUES,
            self::INSERT_SELECT,
            self::ROW_CONSTRUCTOR,
                => true,
            default => false,
        };
    }
}
