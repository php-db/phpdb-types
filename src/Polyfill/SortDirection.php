<?php

declare(strict_types=1);

/**
 * Verbatim polyfill for the PHP 8.6 SortDirection enum.
 *
 * Deprecate when the minimum supported PHP version reaches 8.6; remove in the next major.
 */
if (! enum_exists('SortDirection')) {
    enum SortDirection
    {
        case Ascending;

        case Descending;
    }
}
