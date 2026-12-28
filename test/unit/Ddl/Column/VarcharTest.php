<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Ddl\Column;

use PhpDb\Sql\CharacterSetInterface;
use PhpDb\Sql\CollationInterface;
use PhpDb\Sql\Ddl\Column\Varchar;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\KeywordInterface;
use PhpDb\Sql\LengthInterface;
use PhpDb\Sql\Type\Varchar as VarcharType;
use PhpDb\Sql\TypeInterface;
use PhpDbTest\Sql\Type\VarcharWithMaxLength;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Stringable;

#[CoversClass(Varchar::class)]
#[CoversClass(VarcharType::class)]
#[CoversClass(InvalidArgumentException::class)]
final class VarcharTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function blankNames(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => ['   '];
    }

    #[Test]
    public function itAllowsSubclassHookOverridesForDriverValidation(): void
    {
        static::assertSame(10, (new VarcharWithMaxLength(10))->length);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('VARCHAR length must be greater than zero; 11 given.');

        new VarcharWithMaxLength(11);
    }

    #[Test]
    public function itCarriesTheDeclarationAttributes(): void
    {
        $plain = new Varchar(
            length: 255,
        );
        $declared = new Varchar(
            length: 20,
            characterSet: 'NATIONAL',
            collation: 'NATIONAL_BINARY',
        );

        static::assertInstanceOf(LengthInterface::class, $plain);
        static::assertInstanceOf(CharacterSetInterface::class, $plain);
        static::assertInstanceOf(CollationInterface::class, $plain);
        static::assertSame(255, $plain->length);
        static::assertNull($plain->characterSet);
        static::assertNull($plain->collation);
        static::assertSame(20, $declared->length);
        static::assertSame('NATIONAL', $declared->characterSet);
        static::assertSame('NATIONAL_BINARY', $declared->collation);
    }

    #[Test]
    public function itExposesTheCanonicalKeyword(): void
    {
        $varchar = new Varchar(
            length: 255,
        );

        static::assertInstanceOf(KeywordInterface::class, $varchar);
        static::assertInstanceOf(TypeInterface::class, $varchar);
        static::assertInstanceOf(Stringable::class, $varchar);
        static::assertSame('VARCHAR', $varchar->keyword);
        static::assertNull($varchar->alias);
        static::assertSame('VARCHAR(255)', (string) $varchar);
    }

    #[Test]
    #[DataProvider('blankNames')]
    public function itRejectsABlankCharacterSet(string $characterSet): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Character set name must not be empty.');

        new Varchar(
            length: 20,
            characterSet: $characterSet,
        );
    }

    #[Test]
    #[DataProvider('blankNames')]
    public function itRejectsABlankCollation(string $collation): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Collation name must not be empty.');

        new Varchar(
            length: 20,
            collation: $collation,
        );
    }

    #[Test]
    public function itRejectsANonPositiveLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('VARCHAR length must be greater than zero; 0 given.');

        new Varchar(
            length: 0,
        );
    }

    #[Test]
    public function itRendersTheFullDeclarationWithOptionalAttributes(): void
    {
        static::assertSame(
            'VARCHAR(20) CHARACTER SET utf8mb4',
            (string) new Varchar(
                length: 20,
                characterSet: 'utf8mb4',
            ),
        );
        static::assertSame(
            'VARCHAR(20) COLLATE utf8mb4_bin',
            (string) new Varchar(
                length: 20,
                collation: 'utf8mb4_bin',
            ),
        );
        static::assertSame(
            'VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci',
            (string) new Varchar(
                length: 20,
                characterSet: 'utf8mb4',
                collation: 'utf8mb4_0900_ai_ci',
            ),
        );
    }
}
