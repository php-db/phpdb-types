<?php

declare(strict_types=1);

namespace PhpDb\Sql\Platform;

/**
 * @api
 * @mago-expect lint:too-many-enum-cases
 */
enum SqlFeature: string
{
    case CORE = 'CORE';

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

    case COLLATE = 'COLLATE';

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
}
