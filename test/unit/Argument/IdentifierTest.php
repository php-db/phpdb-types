<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Argument;

use PhpDb\Sql\Argument\Identifier;
use PhpDb\Sql\Argument\QualifiedIdentifier;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_map;

#[CoversClass(Identifier::class)]
#[CoversClass(QualifiedIdentifier::class)]
final class IdentifierTest extends TestCase
{
    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidPartCounts(): iterable
    {
        yield 'none' => [0];
        yield 'one' => [1];
        yield 'four' => [4];
    }

    #[Test]
    public function itBuildsQualifiedNamesFromExplicitParts(): void
    {
        $qualified = new QualifiedIdentifier(
            new Identifier(
                name: 'catalog',
            ),
            new Identifier(
                name: 'schema',
            ),
            new Identifier(
                name: 'table',
            ),
        );

        static::assertSame(
            ['catalog', 'schema', 'table'],
            array_map(static fn(Identifier $part): string => $part->getName(), $qualified->getParts()),
        );
    }

    #[Test]
    public function itKeepsQuotesDotsAndWhitespaceInsideOneName(): void
    {
        foreach (['weird"name', 'schema.table', 'a b', 'name)--', "x'y", '*'] as $name) {
            static::assertSame(
                $name,
                (new Identifier(
                    name: $name,
                ))->getName(),
            );
        }
    }

    #[Test]
    public function itRejectsAnEmptyName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Identifier name must not be empty.');

        new Identifier(
            name: '',
        );
    }

    #[Test]
    #[DataProvider('invalidPartCounts')]
    public function itRejectsFewerThanTwoOrMoreThanThreeParts(int $parts): void
    {
        $this->expectException(InvalidArgumentException::class);

        $identifiers = [];

        for ($index = 0; $index < $parts; $index++) {
            $identifiers[] = new Identifier(
                name: "part{$index}",
            );
        }

        new QualifiedIdentifier(...$identifiers);
    }
}
