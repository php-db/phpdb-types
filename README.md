# phpdb-parser

Private R&D repository for `php-db/phpdb-parser`, a viability prototype of the SQL:2023 parser,
AST and platform compilation layer for php-db 2.0.

**Status:** planning and R&D. No implementation code exists yet. This repository is a sandbox:
design, names, and package layout may change freely until viability is proven. It is not
published and offers no API stability. Once viable, the code migrates into `php-db/phpdb` on its
2.0 branch (`2.0.x`) with git history preserved, and the required changes are made there. This
repository is not the final home.

## Documents

- [Architecture draft](docs/architecture.md): package boundaries, namespace, contracts, the
  injection invariant, and the responsibilities of each driver package.
- [Implementation plan](plan/architecture-sql-parser-1.md): phased, task-level plan for version 1.

## At a glance

- Package: `php-db/phpdb-parser`
- Namespace: `PhpDb\Sql\`, the historical namespace migrated from phpdb core for 2.0
- Target: phpdb 2.0 and the 3.0 line. R&D happens here; the viable result migrates to
  `php-db/phpdb` branch `2.0.x`. There is no compatibility bridge; 0.6.x and 2.0 classes do not
  coexist.
- Input: standard SQL:2023 subset. Dialect SQL is output only and is not parsed back.
- Output: `CompiledStatement` containing platform SQL text and bound parameters.
- Platform strategy: `PhpDb\Sql\Platform\PlatformInterface` (`getCapabilities()` and `compile()`,
  deliberately no `getName()`), implemented in each driver package as `PhpDb\Mysql\Sql\Platform`,
  `PhpDb\Pgsql\Sql\Platform`, and `PhpDb\Sqlite\Sql\Platform`.
- Driver packages own their root namespaces: `phpdb-mysql` is `PhpDb\Mysql\*`, `phpdb-pgsql` is
  `PhpDb\Pgsql\*`, `phpdb-sqlite` is `PhpDb\Sqlite\*`.
- Named adapters (`ReadAdapter`, `WriteAdapter`) remain the only named entry point, provided by
  phpdb's adapter abstract factory; each named adapter owns its driver and platform.
- Retained in phpdb 2.0 core: TableGateway, RowGateway, ResultSet, and the Feature system
  (`PhpDb\Feature\FeatureInterface`, `TableGateway\Feature\*`, `RowGateway\Feature\*`). Gateways
  compile the new `PhpDb\Sql\*` AST through `PlatformInterface::compile()`.
- ResultSet is refactored to `IteratorAggregate` with generators and no userland buffering.
  `RowBufferState` is removed; buffering is owned by `PhpDb\Adapter\Driver\ResultInterface` and
  implemented by each driver's native extension.
- Native row prototype materialization is planned as an opt-in driver capability for prototypes
  the extension can populate (PDO `FETCH_CLASS` with `constructorArgs` and optional
  `PDO::FETCH_PROPS_LATE`, mysqli `fetch_object` with constructor order fixed to
  properties-before-constructor, pgsql `pg_fetch_object`), including proxy `populate()` classes
  such as `RowGateway` where the property write path is invoked; custom populate logic, constructor
  constraints, and Hydrator strategies keep ResultSet mapping, and cross-pass object identity is
  not restored.
- Security invariant: no PHP value can reach compiled SQL text. Runtime values are always bound
  parameters.

## License

BSD-3-Clause. See [LICENSE](LICENSE).
