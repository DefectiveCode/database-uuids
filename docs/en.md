# Introduction

**Database UUIDs** adds database-generated UUIDs to Laravel and Doctrine migrations. When an insert omits the UUID column, the database supplies the ID. The same defaults work for application code, raw SQL, and other clients writing to the same tables.

## Key Features

- **Database-generated keys:** UUIDv7 by default, with v1 and v4 available for primary keys and other UUID columns
- **Deterministic IDs:** Generate UUIDv5 from a namespace and name or derive it from existing row columns
- **Migration helpers:** Generated keys, plain UUID columns, and foreign keys for Laravel and Doctrine
- **Five database engines:** PostgreSQL, MySQL, MariaDB, SQL Server, and SQLite

## Example

```php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Schema::create('widgets', function (Blueprint $table): void {
    $table->primaryUuid();
    $table->string('name');
});

DB::table('widgets')->insert(['name' => 'Example widget']);
```

The database generates the widget's UUIDv7 primary key.

# Installation

Install the package via Composer:

```bash
composer require defectivecode/database-uuids
```

## Requirements

- PHP 8.5 or newer
- Laravel 13 or Doctrine DBAL 4.4 or newer for the corresponding migration integration

## Supported Databases

| Database        | UUID column        | Setup                                                                                                    |
| --------------- | ------------------ | -------------------------------------------------------------------------------------------------------- |
| PostgreSQL 18+  | `uuid`             | Native v4 and v7. Enable [`uuid-ossp`](https://www.postgresql.org/docs/18/uuid-ossp.html) for v1 and v5. |
| MySQL 8.4       | `char(36)`         | No extension. Use row-based replication for nondeterministic defaults.                                   |
| MariaDB 11.7+   | `uuid`             | No extension. Use Laravel's `mariadb` connection driver; Doctrine detects MariaDB over `pdo_mysql`.      |
| SQL Server 2022 | `uniqueidentifier` | No extension. `uniqueidentifier` does not sort by UUID byte order.                                       |
| SQLite          | Text affinity      | Use UTF-8. Load the [SQLite SHA-1 extension](#sqlite-uuidv5) for v5 only.                                |

# Usage

## Laravel Migrations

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

In the migration's `down()` method, drop `orders` before `customers`.

### Laravel UUID Columns and Relationships

Laravel's built-in UUID helpers work alongside the package's macros. Use `uuid()` when the application supplies the value and `foreignUuid()` when the value references another table's key.

```php
use App\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

Schema::table('orders', function (Blueprint $table): void {
    $table->uuid('request_id')->nullable();

    $table->foreignUuid('reviewer_id')
        ->nullable()
        ->constrained('customers')
        ->nullOnDelete();

    $table->foreignUuidFor(Customer::class, 'billing_customer_id')
        ->constrained();
});
```

`foreignUuidFor()` uses the model's table and key name. `foreignIdFor()` also selects UUID storage for string-key models that do not use ULIDs. Put `nullable()` before `constrained()`, and use `constrained('customers', 'customer_uuid')` if the referenced column is named `customer_uuid` rather than `id`.

For polymorphic relationships, `uuidMorphs()` creates the `<name>_type` and `<name>_id` columns and a composite index. Use `nullableUuidMorphs()` if the relationship is optional. These columns do not create a foreign key because the type determines which table holds the related row.

```php
Schema::create('attachments', function (Blueprint $table): void {
    $table->primaryUuid();
    $table->uuidMorphs('attachable');
    $table->nullableUuidMorphs('reviewer');
});
```

## Doctrine Migrations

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

### Doctrine UUID Columns and Relationships

Use `uuid()` for an application-supplied UUID, including UUIDs in join tables or polymorphic references. Use `foreignUuid()` when a column should also have a database foreign-key constraint. Both helpers use the same UUID storage as the generated key and leave the value for the caller to supply.

```php
$uuids->uuid($orders, 'request_id', nullable: true);
$uuids->foreignUuid(
    $orders,
    'reviewer_id',
    'customers',
    foreignColumn: 'id',
    nullable: true,
    options: ['onDelete' => 'SET NULL'],
);

$attachments = $schema->createTable('attachments');
$uuids->primaryUuid($attachments);
$attachments->addColumn('attachable_type', Types::STRING);
$uuids->uuid($attachments, 'attachable_id');
$attachments->addIndex(['attachable_type', 'attachable_id']);
```

### Doctrine Rollback and Schema Inspection

For rollback, queue the drops explicitly in the reverse dependency order. For the `customers` and `orders` example, this keeps SQLite foreign keys enabled even when the tables already contain data:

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

# UUIDv5

## Derive a UUID from Source Columns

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

## Generate a UUID from a Name

To derive a v5 without inserting a row, get the bound query from the factory. Pass the namespace first and the name second:

```php
use DefectiveCode\DatabaseUuids\UuidDefaults;

$sql = (new UuidDefaults)->makeV5('pgsql')->selectSql();
$id = $connection->fetchOne($sql, [$namespace, 'customer:12345']);
```

This example uses Doctrine DBAL. With Laravel, call `$connection->scalar($sql, [$namespace, $name])`. Use `mariadb` as the factory key for MariaDB.

# Configuration

## PostgreSQL UUIDv1 and UUIDv5

Enable the extension before applying migrations that use these UUID versions:

```sql
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
```

The connection's search path must include the extension's schema. On a managed database, the migration role needs permission and the instance must allow `uuid-ossp`.

## SQLite UUIDv5

Build the upstream [SQLite SHA-1 extension](https://github.com/sqlite/sqlite/blob/version-3.46.1/ext/misc/sha1.c) for your platform or use a build provided by your environment. The package doesn't ship native binaries. For example, with the SQLite development headers and a C compiler on Linux:

```bash
cc -shared -fPIC sha1.c -o sha1.so
```

Load it with `Pdo\Sqlite::loadExtension()` before creating the generated column and on every connection that writes to its table. Other writers, including CLI tools, need to load the extension as well. A stored generated column on an existing SQLite table requires a table rebuild.

# Upgrading

Updating Composer does not change defaults already installed in the database. Apply changes in an application migration. If you maintain a shared routine with `SqlScript`, pin the revisions and use `replacing()` so rollback reinstalls the prior definition. For inline defaults, migrate the affected columns explicitly; SQLite may need a rebuild. Keep existing IDs during a default change.

Changing a generated v5 expression is different: it changes the identity derived from existing source values. Plan the data migration and any external references before changing the namespace, source columns, or their order.
