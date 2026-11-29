<p align="center">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://defectivecode.com/logos/logo-animated-dark.png">
      <img width="450" alt="Defective Code Logo" src="https://defectivecode.com/logos/logo-animated-light.png">
    </picture>
</p>

# Database UUIDs

Database-generated UUIDs for PHP applications. The migration APIs use database defaults so that inserts work even when the writer is outside the application.

## Migration integration

- **Laravel 13:** Package discovery registers `primaryUuid(string $column = 'id', int $version = 7)` and `generatedUuid(string $column, int $version = 7)`. Both resolve the default on the Blueprint's own connection and reuse its native `uuid()` type. Continue using `foreignUuid()->constrained()`, `foreignIdFor()` with a string-key model, `uuidMorphs()`, and `nullableUuidMorphs()` for relationships.
- **Doctrine DBAL 4.4 or later:** `DoctrineUuidSchema` exposes `primaryUuid()` and `generatedUuid()` on a DBAL `Table`. Use `foreignUuid()` for a GUID column and its foreign key, or `uuid()` for a plain GUID column in a join table or other reference. These helpers use DBAL's GUID mapping.

Both adapters generate UUIDv7 by default in the database when you omit the UUID column from an insert. Pass `version: 1` or `version: 4` to choose a different default for `primaryUuid()` or `generatedUuid()`. A request for an unregistered driver and UUID version fails before building the column.

## UUIDv7 setup

| Database        | Column type        | Setup                                                                                                |
| --------------- | ------------------ | ---------------------------------------------------------------------------------------------------- |
| PostgreSQL 18+  | `uuid`             | No install script. The default calls native `pg_catalog.uuidv7()`.                                   |
| MySQL 8.4       | `char(36)`         | No install script. The default uses server UTC time and `RANDOM_BYTES()`. Use row-based replication. |
| MariaDB 11.7+   | `uuid`             | No install script. Use the `mariadb` Laravel driver and native `UUID_v7()`.                          |
| SQL Server 2022 | `uniqueidentifier` | No install script. The default uses server UTC time and random bits from `NEWID()`.                  |
| SQLite          | Text affinity      | No install script. The default uses SQLite's clock and PRNG.                                         |

UUIDv7 embeds a UTC timestamp with millisecond precision. The fallback expressions do not guarantee generation order within one millisecond. SQL Server's `uniqueidentifier` ordering differs from UUID byte order. On SQLite, add a generated UUID column during table creation or use an explicit rebuild for existing tables; SQLite cannot add a column with a non-constant default via `ALTER TABLE ADD COLUMN`.

On MariaDB, Doctrine uses `pdo_mysql` and detects the MariaDB platform. If your application introspects the schema before constructing `DoctrineUuidSchema`, register the `uuid` database type as DBAL `guid` when bootstrapping the connection (DoctrineBundle: `mapping_types: { uuid: guid }`).

## UUIDv1, UUIDv4, and UUIDv5

UUIDv1 uses the database clock and a randomized node rather than a hardware address. PostgreSQL requires the [`uuid-ossp` extension](https://www.postgresql.org/docs/18/uuid-ossp.html) for v1 and v5; enable it in a migration before use, with its schema on the connection's search path. UUIDv4 uses native generation where available and inline random-byte expressions on MySQL and SQLite.

UUIDv5 takes a canonical namespace UUID and a name. It is a SQL query with two bound parameters, not an omitted-column default. Configure text connections and databases for UTF-8 so the same name uses the same bytes across engines.

```php
use DefectiveCode\DatabaseUuids\UuidDefaults;

$sql = (new UuidDefaults)->makeV5('pgsql')->selectSql();
$id = $connection->scalar($sql, [$namespace, $name]);
```

For Doctrine DBAL, pass the same SQL and bindings to `$connection->fetchOne()`. Use `mariadb` as the factory key for MariaDB, even though Doctrine connects through `pdo_mysql`.

On SQLite, build and load the upstream [SHA-1 extension](https://github.com/sqlite/sqlite/blob/version-3.46.1/ext/misc/sha1.c) on each connection that runs UUIDv5 queries. With `Pdo\Sqlite`, call `$pdo->loadExtension($path)` before running the query. CI builds this extension for testing; the package does not bundle native binaries.

### Derive a UUIDv5 from row columns

Use a stored generated column when the database should derive the UUID on every write. Keep the primary key separate so changing a source value does not change the row's identity or foreign-key references.

```php
Schema::create('customers', function (Blueprint $table): void {
    $table->primaryUuid();
    $table->string('source_system');
    $table->string('external_id');
    $table->string('name');
    $table->unique(['source_system', 'external_id']);

    $table->generatedUuidV5(
        'source_uuid',
        namespace: 'd66b0185-e157-4f78-b87e-cb9119cafeb4',
        from: ['source_system', 'external_id'],
    )->unique();
});
```

For Doctrine, use non-null string source columns and call `$uuids->generatedUuidV5($table, 'source_uuid', $namespace, ['source_system', 'external_id'])`, then `$table->addUniqueConstraint(['source_uuid'])`. On SQL Server, use a unique constraint here because DBAL's unique index adds a filter that SQL Server disallows on computed columns.

Omit `source_uuid` when inserting. For portable upserts, use the source columns as the conflict key and update only the payload columns. Use non-null, variable-length text source columns and UTF-8 encoding. A single column is the literal UUIDv5 name; multiple columns are encoded in declared order as an UTF-8 byte length, a colon, and the value for each column (`3:crm5:12345`). The namespace and source order are part of the schema: changing them changes the derived IDs.

For SQLite, load the SHA-1 extension before creating the table and on every connection that writes to it, including writers outside PHP. Adding a stored generated column to an existing SQLite table requires a rebuild.

## Installing and upgrading routines

Updating the Composer package does not change a deployed database. Use a new application migration to apply a generator upgrade. Pin the old and new revisions so migration replay and rollback always use the same SQL.

### Shared routines

Install supporting SQL before creating columns that reference it. `SqlScript` passes each statement or batch intact; omit CLI delimiters such as `GO`.

For an initial migration, run `$revision1->install($execute)` in `up()` and `$revision1->uninstall($execute)` in `down()`. In Laravel, `$execute` is `$connection->statement(...)`; in Doctrine Migrations it is `$this->addSql(...)`. Use the same connection as the dependent schema.

For a later migration, given two pinned `SqlScript` revisions:

```php
$upgrade = $revision2->replacing($revision1);

// In up():
$upgrade->install($execute);

// In down():
$upgrade->uninstall($execute);
```

The upgrade runs revision 2's install SQL. Rollback reruns revision 1's install SQL. Each revision must be safe to install over the previous one. The framework still handles migration history and transactions.

- **PostgreSQL:** Install a schema-qualified function and keep its signature stable. `CREATE OR REPLACE FUNCTION` can switch the implementation to a future native generator without changing table defaults or existing IDs.

Only uninstall the original routine after rolling back migrations that depend on it. Keep uninstall non-cascading so a dependency fails visibly rather than silently removing a default.

### Inline defaults on MySQL, SQL Server, and SQLite

MySQL column defaults cannot call stored functions, SQLite has no persistent routine catalog, and SQL Server blocks replacement of a function referenced by a default constraint. The UUIDv7 expressions each have one source in the package, but each column default stores its own copy. To upgrade those defaults, the migration must name the affected columns.

**Proposed workflow; the package does not yet ship this API.** For an application with UUID defaults on `orders.id` and `events.id`:

```text
up():   apply revision 2 to orders.id and events.id
down(): reapply revision 1 to those same columns
```

On MySQL, change only the named columns' defaults. On SQL Server, replace their default constraints. On SQLite, rebuild each affected table once and copy existing IDs unchanged. Before automating the SQLite path, verify that the rebuild preserves rows, indexes, triggers, views, and foreign keys. Only future inserts that omit an ID use the new expression.

## Development

Use PHP 8.5 or newer, Composer 2, and Bun 1.4.5. Install development dependencies with the discovery hook enabled:

```sh
composer install
test -f bun.lock
bun install --frozen-lockfile
```

Run the foundation checks:

```sh
composer validate --strict
composer test -- --order-by random
composer analyse -- --no-progress
composer lint -- --test
bun --bun run format:check
bun --bun run package:check
```

Replay random test order with the reported seed by adding `--random-order-seed <seed>`. CI checks both lowest and stable Composer dependency resolutions on PHP 8.5, with randomized test order.

Use `composer lint` and `bun --bun run format` to apply formatting. Bun is pinned in `package.json`, and formatter scripts force the Bun runtime. `composer.lock` remains ignored for independent library dependency resolution.

Write any JavaScript in the package as TypeScript. The root `tsconfig.json` is strict and type-check only; run `bun --bun run typecheck` and add it to CI once the package has its first `.ts` file.

# Support Guidelines

Thanks for choosing our open source package! Please take a moment to check out these support guidelines. They'll help
you get the most out of our project.

## Community Driven Support

Our open-source project is fueled by our awesome community. If you have questions or need assistance, StackOverflow and
other online resources are your best bets.

## Bugs, and Feature Prioritization

The reality of managing an open-source project means we can't address every reported bug or feature request immediately.
We prioritize issues in the following order:

### 1. Bugs Affecting Our Paid Products

Bugs that impact our paid products will always be our top priority. In some cases, we may only address bugs that affect
us directly.

### 2. Community Pull Requests

If you've identified a bug and have a solution, please submit a pull request. After issues affecting our products, we
give the next highest priority to these community-driven fixes. Once reviewed and approved, we'll merge your solution
and credit your contribution.

### 3. Financial Support

For issues outside the mentioned categories, you can opt to fund their resolution. Each open issue is linked to an order
form where you can contribute financially. We prioritize these issues based on the funding amount provided.

### Community Contributions

Open source thrives when its community is active. Even if you're not fixing bugs, consider contributing through code
improvements, documentation updates, tutorials, or by assisting others in community channels. We highly encourage
everyone, as a community, to help support open-source work.

_To reiterate, DefectiveCode will prioritize bugs based on how they impact our paid products, community pull requests,
and the financial support received for issues._

# License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
