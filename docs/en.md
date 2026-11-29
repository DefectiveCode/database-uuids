# Database UUIDs

Let the database generate IDs when an insert omits the UUID column. Database UUIDs adds migration helpers for Laravel and Doctrine, and the resulting schema works for raw SQL and other writers too.

## Installation

Database UUIDs requires PHP 8.5 or newer. It integrates with Laravel 13 and Doctrine DBAL 4.4 or newer. Install it alongside the framework you use:

```shell
composer require defectivecode/database-uuids
```

The Composer command requires the package to be published or your application to have access to the package repository through Composer.

| Database        | UUID column        | Setup                                                                                                    |
| --------------- | ------------------ | -------------------------------------------------------------------------------------------------------- |
| PostgreSQL 18+  | `uuid`             | Native v4 and v7. Enable [`uuid-ossp`](https://www.postgresql.org/docs/18/uuid-ossp.html) for v1 and v5. |
| MySQL 8.4       | `char(36)`         | No extension. Use row-based replication for nondeterministic defaults.                                   |
| MariaDB 11.7+   | `uuid`             | No extension. Use Laravel's `mariadb` connection driver; Doctrine detects MariaDB over `pdo_mysql`.      |
| SQL Server 2022 | `uniqueidentifier` | No extension. `uniqueidentifier` does not sort by UUID byte order.                                       |
| SQLite          | Text affinity      | Use UTF-8. Load the [SQLite SHA-1 extension](#sqlite-uuidv5) for v5 only.                                |

## Laravel migrations

Laravel discovers the package's Blueprint macros automatically. `primaryUuid()` defaults to v7. Pass `version: 1` or `version: 4` to change the generator. A non-primary `generatedUuid()` column works the same way.

```php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

Schema::create('customers', function (Blueprint $table): void {
    $table->primaryUuid();
    $table->generatedUuid('public_id', version: 4);
    $table->string('name');
});

Schema::create('orders', function (Blueprint $table): void {
    $table->primaryUuid();
    $table->foreignUuid('customer_id')->constrained();
});
```

In the migration's `down()` method, drop `orders` before `customers`. For references, keep using Laravel's `foreignUuid()`, `foreignIdFor()` on string-key models, and `uuidMorphs()` or `nullableUuidMorphs()` as appropriate. Reference columns hold IDs from other rows and have no generator.

## Doctrine migrations

Use the same DBAL connection for the schema helper and the migration. In a Doctrine migration, `$this->connection` is the DBAL connection and `$schema` is the schema passed to `up()`.

```php
use DefectiveCode\DatabaseUuids\Doctrine\DoctrineUuidSchema;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use Doctrine\DBAL\Types\Types;

$uuids = new DoctrineUuidSchema($this->connection, new UuidDefaults);
$customers = $schema->createTable('customers');
$uuids->primaryUuid($customers);
$uuids->generatedUuid($customers, 'public_id', version: 4);
$customers->addColumn('name', Types::STRING);

$orders = $schema->createTable('orders');
$uuids->primaryUuid($orders);
$uuids->foreignUuid($orders, 'customer_id', 'customers');
```

For rollback, queue the drops explicitly in the reverse dependency order. This keeps SQLite foreign keys enabled even when the tables already contain data:

```php
public function down(Schema $schema): void
{
    $this->addSql('DROP TABLE orders');
    $this->addSql('DROP TABLE customers');
}
```

On MariaDB, register the database type `uuid` as DBAL `guid` before running tools that inspect existing tables, including Doctrine Migrations. With DoctrineBundle, set `mapping_types: { uuid: guid }` on the connection. The helper also registers the mapping when it is constructed if the connection has none.

Use explicit migrations for UUID defaults and generated columns. Review automatic Doctrine schema diffs before running them: SQLite DBAL can propose rebuilding an unchanged table because its introspection does not round-trip these column definitions.

The migration helpers define what the database writes. Whether an ORM puts that ID on the PHP object immediately after `create()` or `flush()` depends on its insert and key-readback behavior. Don't use Laravel's `HasUuids` if you want the database default to generate the value.

## Derive a UUIDv5 from source columns

Use v5 when the same namespace and source values should always produce the same UUID. Keep a separate primary key for relationships so changing a source value can't change the row's primary key.

```php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

Schema::create('imported_customers', function (Blueprint $table): void {
    $table->primaryUuid();
    $table->string('source_system', 64);
    $table->string('external_id', 128);
    $table->string('name');
    $table->unique(['source_system', 'external_id']);

    $table->generatedUuidV5(
        'source_uuid',
        namespace: 'd66b0185-e157-4f78-b87e-cb9119cafeb4',
        from: ['source_system', 'external_id'],
    )->unique();
});
```

Omit both UUID columns from writes. Upsert on the source columns so the query also works on SQL Server, where the `MERGE` match needs values present in the input.

```php
use Illuminate\Support\Facades\DB;

DB::table('imported_customers')->upsert(
    ['source_system' => 'crm', 'external_id' => '12345', 'name' => 'Jane Smith'],
    ['source_system', 'external_id'],
    ['name'],
);
```

In Doctrine, use `$uuids->generatedUuidV5($table, 'source_uuid', $namespace, ['source_system', 'external_id'])`, then `$table->addUniqueConstraint(['source_uuid'])`. Use a unique constraint rather than a DBAL unique index here: on SQL Server, DBAL's unique index adds a filter that can't reference a computed column.

Use non-null, variable-length text and UTF-8. A single source column is hashed verbatim. Multiple columns are concatenated in the listed order as UTF-8 byte length, colon, then value: `crm` and `12345` become `3:crm5:12345`. For a given namespace, changing the source values, their order, or the encoding changes the derived ID.

To derive a v5 without inserting a row, get the bound query from the factory. Pass the namespace first and the name second:

```php
use DefectiveCode\DatabaseUuids\UuidDefaults;

$sql = (new UuidDefaults)->makeV5('pgsql')->selectSql();
$id = $connection->fetchOne($sql, [$namespace, 'customer:12345']);
```

This example uses Doctrine DBAL. With Laravel, call `$connection->scalar($sql, [$namespace, $name])`. Use `mariadb` as the factory key for MariaDB.

### PostgreSQL UUIDv1 and UUIDv5

Enable the extension before applying migrations that use these UUID versions:

```sql
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
```

The connection's search path must include the extension's schema. On a managed database, the migration role needs permission and the instance must allow `uuid-ossp`.

### SQLite UUIDv5

Build the upstream [SQLite SHA-1 extension](https://github.com/sqlite/sqlite/blob/version-3.46.1/ext/misc/sha1.c) for your platform or use a build provided by your environment. The package doesn't ship native binaries. For example, with the SQLite development headers and a C compiler on Linux:

```shell
cc -shared -fPIC sha1.c -o sha1.so
```

Load it with `Pdo\Sqlite::loadExtension()` before creating the generated column and on every connection that writes to its table. Other writers, including CLI tools, need to load the extension as well. A stored generated column on an existing SQLite table requires a table rebuild.

## Upgrading a generator

Updating Composer does not change defaults already installed in the database. Apply changes in an application migration. If you maintain a shared routine with `SqlScript`, pin the revisions and use `replacing()` so rollback reinstalls the prior definition. For inline defaults, migrate the affected columns explicitly; SQLite may need a rebuild. Keep existing IDs during a default change.

Changing a generated v5 expression is different: it changes the identity derived from existing source values. Plan the data migration and any external references before changing the namespace, source columns, or their order.
