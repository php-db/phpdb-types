<?php

declare(strict_types=1);

namespace PhpDbTest\Sql\Schema;

use PhpDb\SchemaFactory;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\Platform\Capabilities;
use PhpDb\Sql\Platform\Platform;
use PhpDb\Sql\Select;
use PhpDb\Sql\TableIdentifierInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SchemaFactory::class)]
final class SchemaFactoryTest extends TestCase
{
    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalidMapConfig(): iterable
    {
        $expected = 'Schema configuration key "prefixes" must be an array mapping non-empty strings to non-empty strings.';

        yield 'prefixes not array' => [['prefixes' => 'ww'], $expected];
        yield 'prefixes numeric key' => [['prefixes' => ['session']], $expected];
        yield 'prefixes empty key' => [['prefixes' => ['' => 'ww']], $expected];
        yield 'prefixes empty value' => [['prefixes' => ['session' => '']], $expected];
        yield 'prefixes non-string value' => [['prefixes' => ['session' => 1]], $expected];
        yield 'schemas not array' => [
            ['schemas' => 'app'],
            'Schema configuration key "schemas" must be an array mapping non-empty strings to non-empty strings.',
        ];
        yield 'schemas empty value' => [
            ['schemas' => ['session' => '']],
            'Schema configuration key "schemas" must be an array mapping non-empty strings to non-empty strings.',
        ];
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalidScalarConfig(): iterable
    {
        yield 'empty prefix' => [['prefix' => ''], 'Schema configuration key "prefix" must be a non-empty string.'];
        yield 'empty schema' => [['schema' => ''], 'Schema configuration key "schema" must be a non-empty string.'];
        yield 'empty separator' => [
            ['separator' => ''],
            'Schema configuration key "separator" must be a non-empty string.',
        ];
        yield 'empty backup prefix' => [
            ['backup_prefix' => ''],
            'Schema configuration key "backup_prefix" must be a non-empty string.',
        ];
        yield 'empty backup schema' => [
            ['backup_schema' => ''],
            'Schema configuration key "backup_schema" must be a non-empty string.',
        ];
        yield 'non-string prefix' => [
            ['prefix' => 123],
            'Schema configuration key "prefix" must be a non-empty string.',
        ];
        yield 'non-string schema' => [
            ['schema' => []],
            'Schema configuration key "schema" must be a non-empty string.',
        ];
        yield 'non-string separator' => [
            ['separator' => null],
            'Schema configuration key "separator" must be a non-empty string.',
        ];
    }

    #[Test]
    public function backupAppliesBackupPrefixAndSchema(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'        => 'ww',
                'schema'        => 'public',
                'backup_prefix' => 'bck',
                'backup_schema' => 'backup',
            ],
        );

        $identifier = $factory->backup(
            schema: DefaultSchema::Session,
        );

        static::assertSame('bck_session', $identifier->getTable());
        static::assertSame('backup', $identifier->getSchema());
        static::assertSame('bck', $identifier->getPrefix());
    }

    #[Test]
    public function backupFallsBackToEnumSchemaWhenNoSchemaIsConfigured(): void
    {
        $factory = new SchemaFactory(
            config: ['backup_prefix' => 'bck'],
        );

        static::assertSame(
            'app',
            $factory->backup(
                schema: NamedSchema::Session,
            )
                ->getSchema(),
        );
    }

    #[Test]
    public function backupFallsBackToLiveSchemaWhenNoBackupSchemaIsConfigured(): void
    {
        $factory = new SchemaFactory(
            config: [
                'schema'        => 'public',
                'backup_prefix' => 'bck',
            ],
        );

        static::assertSame(
            'public',
            $factory->backup(
                schema: DefaultSchema::Session,
            )
                ->getSchema(),
        );
    }

    #[Test]
    public function backupIgnoresLiveAndPerTablePrefixes(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'        => 'ww',
                'prefixes'      => ['session' => 'sess'],
                'backup_prefix' => 'bck',
            ],
        );

        static::assertSame(
            'bck_session',
            $factory->backup(
                schema: DefaultSchema::Session,
            )
                ->getTable(),
        );
    }

    #[Test]
    public function backupLeavesTheTableUnprefixedWhenNoBackupPrefixIsConfigured(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'   => 'ww',
                'prefixes' => ['session' => 'sess'],
            ],
        );

        $identifier = $factory->backup(
            schema: DefaultSchema::Session,
        );

        static::assertSame('session', $identifier->getTable());
        static::assertNull($identifier->getPrefix());
    }

    #[Test]
    public function backupPrefersCallTimePrefixOverBackupPrefix(): void
    {
        $factory = new SchemaFactory(
            config: ['backup_prefix' => 'bck'],
        );

        static::assertSame(
            'tmp_session',
            $factory->backup(
                schema: DefaultSchema::Session,
                prefix: 'tmp',
            )
                ->getTable(),
        );
    }

    #[Test]
    public function backupPrefersCallTimeSchemaOverPerTableSchema(): void
    {
        $factory = new SchemaFactory(
            config: [
                'backup_prefix' => 'bck',
                'schemas'       => ['session' => 'tenant'],
            ],
        );

        $identifier = $factory->backup(
            schema: DefaultSchema::Session,
            schemaName: 'archive',
        );

        static::assertSame('archive', $identifier->getSchema());
    }

    #[Test]
    public function backupPrefersCallTimeSeparatorOverConfigured(): void
    {
        $factory = new SchemaFactory(
            config: [
                'backup_prefix' => 'bck',
                'separator'     => '__',
            ],
        );

        static::assertSame(
            'bck--session',
            $factory->backup(
                schema: DefaultSchema::Session,
                separator: '--',
            )
                ->getTable(),
        );
    }

    #[Test]
    public function backupPrefersPerTableSchemaOverBackupSchema(): void
    {
        $factory = new SchemaFactory(
            config: [
                'backup_prefix' => 'bck',
                'backup_schema' => 'backup',
                'schemas'       => ['session' => 'tenant'],
            ],
        );

        static::assertSame(
            'tenant',
            $factory->backup(
                schema: DefaultSchema::Session,
            )
                ->getSchema(),
        );
    }

    #[Test]
    public function itAppliesCallTimeOverrides(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'    => 'ww',
                'schema'    => 'public',
                'separator' => '__',
            ],
        );

        $identifier = $factory(
            DefaultSchema::Session,
            schemaName: 'backup',
            prefix: 'tmp',
            separator: '--',
        );

        static::assertInstanceOf(TableIdentifierInterface::class, $identifier);
        static::assertSame('backup', $identifier->getSchema());
        static::assertSame('tmp', $identifier->getPrefix());
        static::assertSame('--', $identifier->getSeparator());
        static::assertSame('tmp--session', $identifier->getTable());
        static::assertSame('session', $identifier->getUnprefixedTable());
        static::assertSame(['tmp--session', 'backup'], $identifier->getTableAndSchema());
    }

    #[Test]
    public function itAppliesConfiguredPrefixAndLeavesSchemaUnset(): void
    {
        $factory = new SchemaFactory(
            config: ['prefix' => 'ww'],
        );
        $identifier = $factory(DefaultSchema::Session);

        static::assertSame('ww_session', $identifier->getTable());
        static::assertSame('session', $identifier->getUnprefixedTable());
        static::assertSame('ww', $identifier->getPrefix());
        static::assertNull($identifier->getSchema());
        static::assertSame(TableIdentifierInterface::SEPARATOR, $identifier->getSeparator());
    }

    #[Test]
    public function itDefaultsSeparatorToTheTableIdentifierSeparator(): void
    {
        $factory = new SchemaFactory();

        static::assertSame(TableIdentifierInterface::SEPARATOR, $factory->getSeparator());
    }

    #[Test]
    public function itExposesConfiguredValuesViaGetters(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'        => 'ww',
                'separator'     => '__',
                'schema'        => 'public',
                'backup_prefix' => 'bck',
                'backup_schema' => 'backup',
            ],
        );

        static::assertSame('ww', $factory->getPrefix());
        static::assertSame('__', $factory->getSeparator());
        static::assertSame('public', $factory->getSchema());
        static::assertSame('bck', $factory->getBackupPrefix());
        static::assertSame('backup', $factory->getBackupSchema());
    }

    #[Test]
    public function itFeedsAFactoryProducedIdentifierIntoSelectCompilation(): void
    {
        $factory = new SchemaFactory(
            config: ['prefix' => 'ww'],
        );
        $compiled = (new Platform(
            capabilities: new Capabilities(
                features: [],
                maxParameters: 100,
            ),
        ))->compile(
            sqlObject: Select::create()->from(
                table: $factory(NamedSchema::Session),
            ),
        );

        static::assertSame('SELECT * FROM "app"."ww_session"', $compiled->getSql());
    }

    #[Test]
    public function itPrefersConfiguredSchemaOverEnumConstant(): void
    {
        $factory = new SchemaFactory(
            config: ['schema' => 'public'],
        );

        static::assertSame('public', $factory(NamedSchema::Session)->getSchema());
    }

    #[Test]
    public function itPrefersPerTablePrefixOverAppWidePrefix(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'   => 'ww',
                'prefixes' => ['session' => 'sess'],
            ],
        );

        static::assertSame('sess_session', $factory(DefaultSchema::Session)->getTable());
    }

    #[Test]
    public function itPrefersPerTableSchemaOverAppWideSchema(): void
    {
        $factory = new SchemaFactory(
            config: [
                'schema'  => 'public',
                'schemas' => ['session' => 'tenant'],
            ],
        );

        static::assertSame('tenant', $factory(DefaultSchema::Session)->getSchema());
    }

    #[Test]
    public function itPreservesSchemaFromEnumConstant(): void
    {
        $factory = new SchemaFactory(
            config: ['prefix' => 'ww'],
        );

        static::assertSame('app', $factory(NamedSchema::Session)->getSchema());
    }

    #[Test]
    public function itRejectsEmptyCallTimeOverridesThroughTheIdentifier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$prefix must be a valid table prefix or null, empty string given');

        (new SchemaFactory())(DefaultSchema::Session, prefix: '');
    }

    #[Test]
    public function itRejectsEmptyEnumValues(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Schema enum case value must be a non-empty string; an empty string given.');

        (new SchemaFactory())(EmptySchema::Session);
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Test]
    #[DataProvider('invalidMapConfig')]
    public function itRejectsInvalidMapConfigValues(array $config, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new SchemaFactory(
            config: $config,
        );
    }

    /**
     * @param array<array-key, mixed> $config
     */
    #[Test]
    #[DataProvider('invalidScalarConfig')]
    public function itRejectsInvalidScalarConfigValues(array $config, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new SchemaFactory(
            config: $config,
        );
    }

    #[Test]
    public function itRejectsNonStringEnumValues(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Schema enum case value must be a non-empty string; int given.');

        (new SchemaFactory())(IntSchema::Session);
    }

    #[Test]
    public function itRejectsNumericConfigKeys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Schema configuration key "0" is not supported.');

        new SchemaFactory(
            config: ['value'],
        );
    }

    #[Test]
    public function itRejectsUnknownConfigKeys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Schema configuration key "unknown" is not supported.');

        new SchemaFactory(
            config: ['unknown' => 'value'],
        );
    }

    #[Test]
    public function itUsesCustomSeparator(): void
    {
        $factory = new SchemaFactory(
            config: [
                'prefix'    => 'ww',
                'separator' => '__',
            ],
        );

        static::assertSame('ww__session', $factory(DefaultSchema::Session)->getTable());
    }
}
