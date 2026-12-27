<?php

declare(strict_types=1);

namespace PhpDb;

use BackedEnum;
use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\TableIdentifier;
use PhpDb\Sql\TableIdentifierInterface;

use function get_debug_type;
use function in_array;
use function is_array;
use function is_string;

/**
 * Callable factory producing schema-aware table identifiers from a schema enum.
 *
 * Resolution precedence, highest first:
 *
 * - prefix: call-time `$prefix`, `prefixes[$table]`, config `prefix`
 * - schema: call-time `$schemaName`, `schemas[$table]`, config `schema`, enum `NAME`
 * - separator: call-time `$separator`, config `separator`, `TableIdentifierInterface::SEPARATOR`
 *
 * {@see self::backup()} uses the dedicated `backup_prefix` and `backup_schema` values:
 *
 * - prefix: call-time `$prefix`, config `backup_prefix`
 * - schema: call-time `$schemaName`, `schemas[$table]`, config `backup_schema`, config `schema`, enum `NAME`
 *
 * @api
 * @mago-expect lint:cyclomatic-complexity
 */
final readonly class SchemaFactory
{
    private const array SCALAR_KEYS = [
        'prefix',
        'separator',
        'schema',
        'backup_prefix',
        'backup_schema',
    ];

    private const array MAP_KEYS = [
        'prefixes',
        'schemas',
    ];

    /**
     * @var array{
     *     prefix?: string,
     *     separator?: string,
     *     schema?: string,
     *     prefixes?: array<string, string>,
     *     schemas?: array<string, string>,
     *     backup_prefix?: string,
     *     backup_schema?: string,
     * }
     */
    private array $config;

    /**
     * @param array<array-key, mixed> $config
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $key => $value) { // @mago-expect analysis:mixed-assignment
            if (! is_string($key)) {
                throw InvalidArgumentException::forInvalidSchemaConfigKey(
                    key: (string) $key,
                );
            }

            if (in_array($key, self::SCALAR_KEYS, strict: true)) {
                if (! is_string($value) || '' === $value) {
                    throw InvalidArgumentException::forInvalidSchemaConfigValue(
                        key: $key,
                        expected: 'a non-empty string',
                    );
                }

                continue;
            }

            if (in_array($key, self::MAP_KEYS, strict: true)) {
                self::assertStringMap(
                    key: $key,
                    value: $value,
                );

                continue;
            }

            throw InvalidArgumentException::forInvalidSchemaConfigKey(
                key: $key,
            );
        }

        $this->config = $config; // @mago-expect analysis:invalid-property-assignment-value
    }

    private static function assertStringMap(string $key, mixed $value): void
    {
        if (! is_array($value)) {
            throw InvalidArgumentException::forInvalidSchemaConfigValue(
                key: $key,
                expected: 'an array mapping non-empty strings to non-empty strings',
            );
        }

        foreach ($value as $entryKey => $entryValue) { // @mago-expect analysis:mixed-assignment
            if (! is_string($entryKey) || '' === $entryKey || ! is_string($entryValue) || '' === $entryValue) {
                throw InvalidArgumentException::forInvalidSchemaConfigValue(
                    key: $key,
                    expected: 'an array mapping non-empty strings to non-empty strings',
                );
            }
        }
    }

    private static function tableName(SchemaInterface&BackedEnum $schema): string
    {
        $value = $schema->value;

        if (! is_string($value) || '' === $value) {
            throw InvalidArgumentException::forInvalidSchemaEnumValue(
                given: is_string($value) ? 'an empty string' : get_debug_type($value),
            );
        }

        return $value;
    }

    /**
     * @throws InvalidArgumentException When the schema enum value is not a non-empty string.
     */
    public function backup(
        SchemaInterface&BackedEnum $schema,
        ?string $schemaName = null,
        ?string $prefix = null,
        ?string $separator = null,
    ): TableIdentifierInterface {
        $name = self::tableName(
            schema: $schema,
        );
        $schemas       = $this->config['schemas'] ?? [];
        $enumSchema    = $schema::NAME;
        $defaultSchema = '' === $enumSchema ? null : $enumSchema; // @mago-expect analysis:redundant-comparison, analysis:redundant-condition

        return new TableIdentifier(
            table: $name,
            schema: $schemaName
            ?? $schemas[$name]
            ?? $this->config['backup_schema']
            ?? $this->config['schema']
            ?? $defaultSchema,
            prefix: $prefix ?? $this->config['backup_prefix'] ?? null,
            separator: $separator ?? $this->config['separator'] ?? TableIdentifierInterface::SEPARATOR,
        );
    }

    public function getBackupPrefix(): ?string
    {
        return $this->config['backup_prefix'] ?? null;
    }

    public function getBackupSchema(): ?string
    {
        return $this->config['backup_schema'] ?? null;
    }

    public function getPrefix(): ?string
    {
        return $this->config['prefix'] ?? null;
    }

    public function getSchema(): ?string
    {
        return $this->config['schema'] ?? null;
    }

    public function getSeparator(): string
    {
        return $this->config['separator'] ?? TableIdentifierInterface::SEPARATOR;
    }

    /**
     * @throws InvalidArgumentException When the schema enum value is not a non-empty string.
     */
    public function __invoke(
        SchemaInterface&BackedEnum $schema,
        ?string $schemaName = null,
        ?string $prefix = null,
        ?string $separator = null,
    ): TableIdentifierInterface {
        $name = self::tableName(
            schema: $schema,
        );
        $prefixes      = $this->config['prefixes'] ?? [];
        $schemas       = $this->config['schemas'] ?? [];
        $enumSchema    = $schema::NAME;
        $defaultSchema = '' === $enumSchema ? null : $enumSchema; // @mago-expect analysis:redundant-comparison, analysis:redundant-condition

        return new TableIdentifier(
            table: $name,
            schema: $schemaName
            ?? $schemas[$name]
            ?? $this->config['schema']
            ?? $defaultSchema,
            prefix: $prefix ?? $prefixes[$name] ?? $this->config['prefix'] ?? null,
            separator: $separator ?? $this->config['separator'] ?? TableIdentifierInterface::SEPARATOR,
        );
    }
}
