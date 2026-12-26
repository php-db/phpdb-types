# phpdb-parser

Private planning repository for `php-db/phpdb-parser`, the SQL:2023 parser, AST and platform
compilation layer for the php-db 2.x/3.x line.

**Status:** planning. No implementation code exists yet.

## Documents

- [Architecture draft](docs/architecture.md): package boundaries, namespace, contracts, the
  injection invariant, and the responsibilities of each driver package.
- [Implementation plan](plan/architecture-sql-parser-1.md): phased, task-level plan for version 1.

## At a glance

- Package: `php-db/phpdb-parser`
- Namespace: `PhpDb\Sql\`, the historical namespace migrated from phpdb core for 2.0
- Target: phpdb 2.0 and the 3.0 line. There is no compatibility bridge; 0.6.x and 2.0 classes do
  not coexist.
- Input: standard SQL:2023 subset. Dialect SQL is output only and is not parsed back.
- Output: `CompiledStatement` containing platform SQL text and bound parameters.
- Platform strategy: `PhpDb\Sql\Platform\PlatformInterface`, implemented in each driver package
  as `PhpDb\Mysql\Sql\Platform`, `PhpDb\Pgsql\Sql\Platform`, and `PhpDb\Sqlite\Sql\Platform`.
- Security invariant: no PHP value can reach compiled SQL text. Runtime values are always bound
  parameters.

## License

BSD-3-Clause. See [LICENSE](LICENSE).
