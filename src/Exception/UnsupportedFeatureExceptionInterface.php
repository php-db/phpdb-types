<?php

declare(strict_types=1);

namespace PhpDb\Sql\Exception;

use PhpDb\Sql\Platform\SqlFeature;
use PhpDb\Sql\SourceSpan;

/**
 * Contract for capability failures carrying the SQL feature and optional source location.
 *
 * @api
 */
interface UnsupportedFeatureExceptionInterface extends ExceptionInterface
{
    public function getFeature(): SqlFeature;

    public function getPlatformName(): ?string;

    public function getSourceSpan(): ?SourceSpan;
}
