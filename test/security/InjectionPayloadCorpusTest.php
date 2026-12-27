<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Security;

use PhpDb\Sql\Argument\Value;
use PhpDb\Sql\Platform\Capabilities;
use PhpDb\Sql\Platform\Platform;
use PhpDb\Sql\Platform\SqlFeature;
use PhpDb\Sql\Select;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SortDirection;

use function array_map;
use function str_replace;

/**
 * Runtime values must never influence compiled SQL text: the SQL is byte-identical for every
 * payload and the payload appears only in the parameter container.
 */
final class InjectionPayloadCorpusTest extends TestCase
{
    private const array PAYLOADS = [
        "' OR 1=1 --",
        '" OR "1"="1',
        "\\'; DROP TABLE users; --",
        "\0",
        '/* comment */',
        "'; SELECT pg_sleep(10); --",
        '$1',
        '? OR 1=1 --',
        'name`; DROP TABLE users; --',
        "\u{2019}; DELETE FROM users WHERE 1=1; --",
    ];

    #[Test]
    public function adversarialIdentifiersAreQuotedWholeWithDoubledQuoteCharacters(): void
    {
        $platform = $this->platform();

        foreach (self::PAYLOADS as $payload) {
            $quoted =
                '"'
                . str_replace(
                    search: '"',
                    replace: '""',
                    subject: $payload,
                )
                . '"';

            $compiled = $platform->compile(
                sqlObject: Select::create()
                    ->columns(
                        columns: [$payload],
                    )
                    ->from(
                        table: $payload,
                    ),
            );

            static::assertSame("SELECT {$quoted} FROM {$quoted}", $compiled->getSql());
        }
    }

    #[Test]
    public function runtimeValuesNeverAlterCompiledSql(): void
    {
        $platform = $this->platform();
        $baseline = null;

        foreach (self::PAYLOADS as $payload) {
            $compiled = $platform->compile(
                sqlObject: Select::create()
                    ->columns(
                        columns: ['id'],
                    )
                    ->from(
                        table: 'users',
                    )
                    ->where(
                        predicate: ['name' => $payload, 'email' => [$payload, 'x@example.com']],
                    )
                    ->order(
                        order: ['id' => SortDirection::Ascending],
                    )
                    ->limit(
                        limit: 10,
                    ),
            );

            $expected =
                'SELECT "id" FROM "users" WHERE "name" = ? AND "email" IN (?, ?) '
                . 'ORDER BY "id" ASC FETCH FIRST 10 ROWS ONLY';

            static::assertSame($expected, $compiled->getSql());
            static::assertStringNotContainsString($payload, $compiled->getSql());

            static::assertSame(
                [$payload, $payload, 'x@example.com'],
                array_map(
                    static fn(Value $value): mixed => $value->getValue(),
                    $compiled->getParameterContainer()->toArray(),
                ),
            );

            $baseline ??= $compiled->getSql();
            static::assertSame($baseline, $compiled->getSql());
        }
    }

    private function platform(): Platform
    {
        return new Platform(
            capabilities: new Capabilities(
                features: SqlFeature::cases(),
                maxParameters: 65_535,
            ),
        );
    }
}
