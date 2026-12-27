<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Platform;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Platform\Capabilities;
use PhpDb\Sql\Platform\SqlFeature;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function in_array;

#[CoversClass(Capabilities::class)]
#[CoversClass(SqlFeature::class)]
final class CapabilitiesTest extends TestCase
{
    #[Test]
    public function itAlwaysSupportsEveryCommonProfileFeatureEvenWithNoOptionalFeaturesListed(): void
    {
        $capabilities = new Capabilities(
            features: [],
            maxParameters: 65_535,
        );

        foreach ($this->commonProfileFeatures() as $feature) {
            static::assertTrue($feature->isBaseline(), $feature->value);
            static::assertTrue(
                $capabilities->supports(
                    feature: $feature,
                ),
                $feature->value,
            );
        }
    }

    #[Test]
    public function itAlwaysSupportsTheCommonProfileAndOnlyListedOptionalFeatures(): void
    {
        $capabilities = new Capabilities(
            features: [SqlFeature::F292, SqlFeature::T626],
            maxParameters: 65_535,
        );

        static::assertTrue($capabilities->supports(
            feature: SqlFeature::CORE,
        ));
        static::assertTrue($capabilities->supports(
            feature: SqlFeature::CTE,
        ));
        static::assertTrue($capabilities->supports(
            feature: SqlFeature::OFFSET_FETCH,
        ));
        static::assertTrue($capabilities->supports(
            feature: SqlFeature::F292,
        ));
        static::assertTrue($capabilities->supports(
            feature: SqlFeature::T626,
        ));
        static::assertFalse($capabilities->supports(
            feature: SqlFeature::T054,
        ));
        static::assertFalse($capabilities->supports(
            feature: SqlFeature::FILTER,
        ));
        static::assertSame(65_535, $capabilities->maxParameters());
    }

    #[Test]
    public function itGatesFeaturesOutsideTheCommonProfileUntilListed(): void
    {
        $gated = [
            SqlFeature::F292,
            SqlFeature::T054,
            SqlFeature::T626,
            SqlFeature::FILTER,
            SqlFeature::RETURNING,
            SqlFeature::E051_09,
            SqlFeature::F051_01,
            SqlFeature::WITH_DML,
        ];
        $empty = new Capabilities(
            features: [],
            maxParameters: 65_535,
        );
        $enabled = new Capabilities(
            features: [
                SqlFeature::FILTER,
                SqlFeature::RETURNING,
                SqlFeature::E051_09,
                SqlFeature::F051_01,
            ],
            maxParameters: 65_535,
        );

        foreach ($gated as $feature) {
            static::assertFalse($feature->isBaseline(), $feature->value);
            static::assertFalse(
                $empty->supports(
                    feature: $feature,
                ),
                $feature->value,
            );
        }

        static::assertTrue($enabled->supports(
            feature: SqlFeature::FILTER,
        ));
        static::assertTrue($enabled->supports(
            feature: SqlFeature::RETURNING,
        ));
        static::assertTrue($enabled->supports(
            feature: SqlFeature::E051_09,
        ));
        static::assertTrue($enabled->supports(
            feature: SqlFeature::F051_01,
        ));
        static::assertFalse($enabled->supports(
            feature: SqlFeature::T054,
        ));
    }

    #[Test]
    public function itOnlyClassifiesTheDocumentedCommonProfileCasesAsBaseline(): void
    {
        $baseline = $this->commonProfileFeatures();

        static::assertCount(23, $baseline);

        foreach (SqlFeature::cases() as $feature) {
            static::assertSame(
                in_array(
                    needle: $feature,
                    haystack: $baseline,
                    strict: true,
                ),
                $feature->isBaseline(),
                $feature->value,
            );
        }
    }

    #[Test]
    public function itRejectsANonPositiveParameterLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Capabilities(
            features: [],
            maxParameters: 0,
        );
    }

    /**
     * @return list<SqlFeature>
     */
    private function commonProfileFeatures(): array
    {
        return [
            SqlFeature::CORE,
            SqlFeature::CTE,
            SqlFeature::RECURSIVE_CTE,
            SqlFeature::CTE_IN_SUBQUERY,
            SqlFeature::WITH_INSERT,
            SqlFeature::WINDOW_FUNCTION,
            SqlFeature::NAMED_WINDOW,
            SqlFeature::WINDOW_FRAME_ROWS,
            SqlFeature::WINDOW_FRAME_RANGE,
            SqlFeature::IS_DISTINCT_FROM,
            SqlFeature::IS_TRUTH_VALUE,
            SqlFeature::BOOLEAN_LITERAL,
            SqlFeature::COLLATE_CLAUSE,
            SqlFeature::OFFSET_FETCH,
            SqlFeature::FETCH_FIRST,
            SqlFeature::OFFSET_ROWS,
            SqlFeature::INTERSECT,
            SqlFeature::NATURAL_JOIN,
            SqlFeature::JOIN_USING,
            SqlFeature::INSERT_DEFAULT_VALUES,
            SqlFeature::MULTI_ROW_VALUES,
            SqlFeature::INSERT_SELECT,
            SqlFeature::ROW_CONSTRUCTOR,
        ];
    }
}
