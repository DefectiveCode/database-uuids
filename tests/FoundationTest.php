<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Tests;

use DomainException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Orchestra\Testbench\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use DefectiveCode\DatabaseUuids\SqlScript;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use DefectiveCode\DatabaseUuids\Doctrine\DoctrineUuidSchema;
use DefectiveCode\DatabaseUuids\Laravel\DatabaseUuidsServiceProvider;

class FoundationTest extends TestCase
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [DatabaseUuidsServiceProvider::class];
    }

    public function testLaravelMacroUsesTheBlueprintConnectionAndRegisteredDefault(): void
    {
        config(['database.connections.uuid_testing' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        config(['database.default' => 'unused_connection']);

        $connection = DB::connection('uuid_testing');
        app(UuidDefaults::class)->register('sqlite', 7, new FixtureDefault);
        $connection->getSchemaBuilder()->create('widgets', function (Blueprint $table): void {
            $table->__call('primaryUuid', []);
            $table->string('name');
        });

        $connection->insert('INSERT INTO widgets (name) VALUES (?)', ['Example']);

        $this->assertSame('fixture-id', $connection->table('widgets')->value('id'));
        $this->assertTrue($connection->getSchemaBuilder()->hasIndex('widgets', ['id'], 'primary'));
    }

    public function testDoctrineCreatesAPrimaryKeyWithAnUnquotedDefaultExpression(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $defaults = new UuidDefaults;
        $defaults->register('sqlite', 4, new FixtureDefault);
        $schema = new Schema;
        $table = $schema->createTable('widgets');
        new DoctrineUuidSchema($connection, $defaults)->primaryUuid($table, 'widget_id', version: 4);

        $manager = $connection->createSchemaManager();
        $manager->createTable($table);
        $connection->executeStatement('INSERT INTO widgets DEFAULT VALUES');

        $this->assertSame('fixture-id', $connection->fetchOne('SELECT widget_id FROM widgets'));
        $this->assertSame(['widget_id'], $manager->introspectTable('widgets')->getPrimaryKey()?->getColumns());
    }

    public function testScriptInstallsAndRemovesSqlInOrder(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $script = new SqlScript(
            ['CREATE TABLE source (value TEXT)', "INSERT INTO source VALUES ('installed')", 'CREATE VIEW installed AS SELECT value FROM source'],
            ['DROP VIEW installed', 'DROP TABLE source'],
        );

        $script->install($connection->executeStatement(...));
        $this->assertSame('installed', $connection->fetchOne('SELECT value FROM installed'));

        $script->uninstall($connection->executeStatement(...));
        $this->assertSame([], $connection->createSchemaManager()->listTableNames());
        $this->assertSame([], $connection->createSchemaManager()->listViews());
    }

    public function testAnUnsupportedDefaultFailsBeforeTheTableIsCreated(): void
    {
        $connection = DB::connection('testing');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No UUIDv4 column default is registered for sqlite.');

        $connection->getSchemaBuilder()->create('unsupported', fn (Blueprint $table) => $table->__call('primaryUuid', ['version' => 4]));
    }
}
