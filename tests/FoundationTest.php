<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Tests;

use DomainException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Orchestra\Testbench\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use DefectiveCode\DatabaseUuids\SqlScript;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use DefectiveCode\DatabaseUuids\Doctrine\DoctrineUuidSchema;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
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
        $uuids = new DoctrineUuidSchema($connection, $defaults);
        $uuids->primaryUuid($table, 'widget_id', version: 4);
        $uuids->generatedUuid($table, 'public_id', version: 4);

        $manager = $connection->createSchemaManager();
        $manager->createTable($table);
        $connection->executeStatement('INSERT INTO widgets DEFAULT VALUES');

        $this->assertSame('fixture-id', $connection->fetchOne('SELECT widget_id FROM widgets'));
        $this->assertSame('fixture-id', $connection->fetchOne('SELECT public_id FROM widgets'));
        $this->assertSame(['widget_id'], $manager->introspectTable('widgets')->getPrimaryKey()?->getColumns());
    }

    public function testLaravelNativeRelationshipColumnsAcceptGeneratedKeys(): void
    {
        $connection = DB::connection('testing');
        $connection->statement('PRAGMA foreign_keys = ON');
        app(UuidDefaults::class)->register('sqlite', 7, new FixtureDefault);
        $schema = $connection->getSchemaBuilder();
        $schema->create('widgets', function (Blueprint $table): void {
            $table->__call('primaryUuid', []);
            $table->__call('generatedUuid', ['public_id']);
        });
        $widget = new class extends Model
        {
            protected $table = 'widgets';

            protected $keyType = 'string';
        };
        $schema->create('attachments', function (Blueprint $table) use ($widget): void {
            $table->foreignUuid('widget_id')->constrained();
            $table->foreignIdFor($widget, 'related_widget_id')->constrained();
            $table->uuidMorphs('owner');
            $table->nullableUuidMorphs('reviewer');
        });

        $connection->insert('INSERT INTO widgets DEFAULT VALUES');
        $this->assertSame('fixture-id', $connection->table('widgets')->value('public_id'));
        $connection->insert('INSERT INTO attachments (widget_id, related_widget_id, owner_type, owner_id) VALUES (?, ?, ?, ?)', ['fixture-id', 'fixture-id', 'widget', 'fixture-id']);

        $this->assertSame('fixture-id', $connection->table('attachments')->value('owner_id'));
        $this->assertNull($connection->table('attachments')->value('reviewer_id'));
        $this->assertTrue($schema->hasIndex('attachments', ['owner_type', 'owner_id']));
        $this->assertTrue($schema->hasIndex('attachments', ['reviewer_type', 'reviewer_id']));
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');
        $connection->update('UPDATE attachments SET related_widget_id = ?', ['missing']);
    }

    public function testDoctrineRelationshipColumnsAcceptGeneratedKeys(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('PRAGMA foreign_keys = ON');
        $defaults = new UuidDefaults;
        $defaults->register('sqlite', 7, new FixtureDefault);
        $uuids = new DoctrineUuidSchema($connection, $defaults);
        $schema = new Schema;
        $widgets = $schema->createTable('widgets');
        $attachments = $schema->createTable('attachments');
        $uuids->primaryUuid($widgets, 'widget_id');
        $uuids->foreignUuid($attachments, 'widget_id', 'widgets', 'widget_id');
        $uuids->uuid($attachments, 'owner_id');
        $uuids->uuid($attachments, 'reviewer_id', nullable: true);

        $manager = $connection->createSchemaManager();
        $manager->createTable($widgets);
        $manager->createTable($attachments);
        $connection->executeStatement('INSERT INTO widgets DEFAULT VALUES');
        $connection->insert('attachments', ['widget_id' => 'fixture-id', 'owner_id' => 'fixture-id']);

        $this->assertSame('fixture-id', $connection->fetchOne('SELECT owner_id FROM attachments'));
        $this->assertNull($connection->fetchOne('SELECT reviewer_id FROM attachments'));
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $connection->executeStatement('UPDATE attachments SET widget_id = ?', ['missing']);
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

    public function testReplacingAScriptRestoresThePreviousInstallStatementsOnRollback(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $revisionOne = new SqlScript(
            ['DROP VIEW IF EXISTS current_revision', 'CREATE VIEW current_revision AS SELECT 1 AS version'],
            ['DROP VIEW current_revision'],
        );
        $revisionTwo = new SqlScript(
            ['DROP VIEW IF EXISTS current_revision', 'CREATE VIEW current_revision AS SELECT 2 AS version'],
            ['DROP VIEW current_revision'],
        );
        $upgrade = $revisionTwo->replacing($revisionOne);

        $revisionOne->install($connection->executeStatement(...));
        $upgrade->install($connection->executeStatement(...));
        $this->assertSame(2, $connection->fetchOne('SELECT version FROM current_revision'));

        $upgrade->uninstall($connection->executeStatement(...));
        $this->assertSame(1, $connection->fetchOne('SELECT version FROM current_revision'));
    }

    public function testAnUnsupportedDefaultFailsBeforeTheTableIsCreated(): void
    {
        $connection = DB::connection('testing');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No UUIDv4 column default is registered for sqlite.');

        $connection->getSchemaBuilder()->create('unsupported', fn (Blueprint $table) => $table->__call('primaryUuid', ['version' => 4]));
    }
}
