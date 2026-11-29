<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Tests;

use Pdo\Sqlite;
use Ramsey\Uuid\Uuid;
use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Orchestra\Testbench\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Database\Connection as LaravelConnection;
use DefectiveCode\DatabaseUuids\Doctrine\DoctrineUuidSchema;
use DefectiveCode\DatabaseUuids\Laravel\DatabaseUuidsServiceProvider;

class UuidGenerationTest extends TestCase
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [DatabaseUuidsServiceProvider::class];
    }

    /** @return array{string, LaravelConnection, Connection} */
    protected function connections(): array
    {
        $driver = getenv('UUID_TEST_DRIVER') ?: 'sqlite';
        $host = '127.0.0.1';
        $port = (int) getenv('UUID_TEST_PORT');
        $database = getenv('UUID_TEST_DATABASE') ?: ':memory:';
        $username = getenv('UUID_TEST_USERNAME') ?: '';
        $password = getenv('UUID_TEST_PASSWORD') ?: '';

        config(['database.connections.uuid_v7' => [
            'driver' => $driver,
            'database' => $database,
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'password' => $password,
            ...match ($driver) {
                'mysql', 'mariadb' => ['charset' => 'utf8mb4'],
                default => [],
            },
            'encrypt' => 'yes',
            'trust_server_certificate' => 'true',
        ]]);
        $laravel = DB::connection('uuid_v7');
        $doctrine = DriverManager::getConnection($driver === 'sqlite'
            ? ['driver' => 'pdo_sqlite', 'memory' => true]
            : [
                'driver' => match ($driver) {
                    'pgsql' => 'pdo_pgsql',
                    'mysql', 'mariadb' => 'pdo_mysql',
                    'sqlsrv' => 'pdo_sqlsrv',
                    default => throw new InvalidArgumentException("Unknown test driver: {$driver}"),
                },
                'host' => $host,
                'port' => $port,
                'dbname' => $database,
                'user' => $username,
                'password' => $password,
                ...match ($driver) {
                    'mysql', 'mariadb' => ['charset' => 'utf8mb4'],
                    default => [],
                },
                'driverOptions' => $driver === 'sqlsrv' ? ['TrustServerCertificate' => '1'] : [],
            ]);

        return [$driver, $laravel, $doctrine];
    }

    /** @return array<string, array{int}> */
    public static function defaultVersions(): array
    {
        return ['v1' => [1], 'v4' => [4], 'v7' => [7]];
    }

    #[DataProvider('defaultVersions')]
    public function testDatabaseGeneratesDefaultsForBothFrameworks(int $version): void
    {
        [$driver, $laravel, $doctrine] = $this->connections();
        if ($driver === 'pgsql' && $version === 1) {
            $doctrine->executeStatement('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');
        }

        $manager = $doctrine->createSchemaManager();
        $laravelSchema = $laravel->getSchemaBuilder();
        $laravelSchema->dropIfExists('laravel_v7');

        if ($manager->tablesExist(['doctrine_v7'])) {
            $manager->dropTable('doctrine_v7');
        }

        $laravelSchema->create('laravel_v7', function (Blueprint $table) use ($version): void {
            $table->__call('primaryUuid', $version === 7 ? [] : ['version' => $version]);
            $table->__call('generatedUuid', ['public_id', $version]);
            $table->integer('marker');
        });
        $schema = new Schema;
        $table = $schema->createTable('doctrine_v7');
        $uuids = new DoctrineUuidSchema($doctrine, new UuidDefaults);
        $uuids->primaryUuid($table, version: $version);
        $uuids->generatedUuid($table, 'public_id', $version);
        $table->addColumn('marker', 'integer');
        $manager->createTable($table);

        $before = (int) floor(microtime(true) * 1000);
        $values = implode(', ', array_fill(0, 512, '(1)'));
        $laravel->statement('INSERT INTO laravel_v7 (marker) VALUES '.$values);
        $doctrine->executeStatement('INSERT INTO doctrine_v7 (marker) VALUES '.$values);
        $after = (int) ceil(microtime(true) * 1000);

        $this->assertGeneratedValues($laravel->table('laravel_v7')->pluck('id')->all(), $version, $before, $after);
        $this->assertGeneratedValues($laravel->table('laravel_v7')->pluck('public_id')->all(), $version, $before, $after);
        $this->assertGeneratedValues($doctrine->fetchFirstColumn('SELECT id FROM doctrine_v7'), $version, $before, $after);
        $this->assertGeneratedValues($doctrine->fetchFirstColumn('SELECT public_id FROM doctrine_v7'), $version, $before, $after);

        $explicit = '01890a5d-ac96-774b-9a8a-85e4f16cf9fc';
        $laravel->insert('INSERT INTO laravel_v7 (id, marker) VALUES (?, 2)', [$explicit]);
        $doctrine->insert('doctrine_v7', ['id' => $explicit, 'marker' => 2]);
        $laravelId = $laravel->table('laravel_v7')->where('marker', 2)->value('id');
        $doctrineId = $doctrine->fetchOne('SELECT id FROM doctrine_v7 WHERE marker = 2');
        $this->assertIsString($laravelId);
        $this->assertIsString($doctrineId);
        $this->assertSame($explicit, strtolower($laravelId));
        $this->assertSame($explicit, strtolower($doctrineId));

        if ($driver === 'mariadb' && $version === 7) {
            $this->assertSame('uuid', $laravelSchema->getColumnType('laravel_v7', 'id'));
            $this->assertSame('uuid', $laravelSchema->getColumnType('laravel_v7', 'public_id'));
            $this->assertTrue($manager->introspectTable('doctrine_v7')->hasColumn('id'));
            $this->assertSame(['uuid', 'uuid'], $doctrine->fetchFirstColumn(
                'SELECT data_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name IN (?, ?)',
                ['doctrine_v7', 'id', 'public_id'],
            ));

            $references = $schema->createTable('doctrine_v7_references');
            $uuids->foreignUuid($references, 'parent_id', 'laravel_v7', nullable: true);
            $manager->createTable($references);
            $doctrine->insert('doctrine_v7_references', ['parent_id' => $explicit]);
            $doctrine->insert('doctrine_v7_references', ['parent_id' => null]);
            $this->assertSame(2, $doctrine->fetchOne('SELECT COUNT(*) FROM doctrine_v7_references'));
            $manager->dropTable('doctrine_v7_references');
        }

        $laravelSchema->drop('laravel_v7');
        $manager->dropTable('doctrine_v7');
    }

    public function testDatabaseGeneratesNameBasedUuidV5(): void
    {
        [$driver, $laravel, $doctrine] = $this->connections();
        if ($driver === 'pgsql') {
            $doctrine->executeStatement('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');
        }
        if ($driver === 'sqlite') {
            $extension = getenv('UUID_TEST_SQLITE_SHA1');
            if ($extension === false) {
                $this->markTestSkipped('Set UUID_TEST_SQLITE_SHA1 to the path of the upstream SQLite SHA-1 extension.');
            }
            foreach ([$laravel->getPdo(), $doctrine->getNativeConnection()] as $pdo) {
                $this->assertInstanceOf(Sqlite::class, $pdo);
                $pdo->loadExtension($extension);
            }
        }

        $sql = new UuidDefaults()->makeV5($driver)->selectSql();
        $namespace = Uuid::NAMESPACE_DNS;
        foreach (['www.example.com', '', "Événement 🎫 ' ".str_repeat('x', 50)] as $name) {
            $expected = Uuid::uuid5($namespace, $name)->toString();
            $this->assertSame($expected, $laravel->scalar($sql, [$namespace, $name]));
            $this->assertSame($expected, $doctrine->fetchOne($sql, [$namespace, $name]));
        }

        $laravelSchema = $laravel->getSchemaBuilder();
        $laravelSchema->create('laravel_name_uuid', function (Blueprint $table) use ($namespace): void {
            $table->__call('primaryUuid', []);
            $table->string('source_system');
            $table->string('external_id');
            $table->string('name')->default('Original');
            $table->unique(['source_system', 'external_id']);
            $table->__call('generatedUuidV5', ['source_uuid', $namespace, ['source_system', 'external_id']]);
            $table->unique('source_uuid');
            $table->__call('generatedUuidV5', ['external_uuid', $namespace, ['external_id']]);
        });
        $schema = new Schema;
        $table = $schema->createTable('doctrine_name_uuid');
        $table->addColumn('source_system', 'string', ['length' => 64]);
        $table->addColumn('external_id', 'string', ['length' => 64]);
        $uuids = new DoctrineUuidSchema($doctrine, new UuidDefaults);
        $uuids->generatedUuidV5($table, 'source_uuid', $namespace, ['source_system', 'external_id']);
        $uuids->generatedUuidV5($table, 'external_uuid', $namespace, ['external_id']);
        $table->addUniqueConstraint(['source_uuid']);
        $manager = $doctrine->createSchemaManager();
        $manager->createTable($table);

        foreach ([['ab', 'c'], ['a', 'bc'], ['É:', '🎫 ']] as [$source, $externalId]) {
            $data = ['source_system' => $source, 'external_id' => $externalId];
            $laravel->table('laravel_name_uuid')->insert($data);
            $doctrine->insert('doctrine_name_uuid', $data);
            $expected = Uuid::uuid5($namespace, strlen($source).':'.$source.strlen($externalId).':'.$externalId)->toString();
            $expectedSingle = Uuid::uuid5($namespace, $externalId)->toString();
            $laravelRow = $laravel->selectOne('SELECT source_uuid, external_uuid FROM laravel_name_uuid WHERE source_system = ? AND external_id = ?', [$source, $externalId]);
            $doctrineRow = $doctrine->fetchAssociative('SELECT source_uuid, external_uuid FROM doctrine_name_uuid WHERE source_system = ? AND external_id = ?', [$source, $externalId]);
            $this->assertIsObject($laravelRow);
            $this->assertIsArray($doctrineRow);
            foreach ([(array) $laravelRow, $doctrineRow] as $row) {
                $this->assertIsString($row['source_uuid']);
                $this->assertIsString($row['external_uuid']);
                $this->assertSame($expected, strtolower($row['source_uuid']));
                $this->assertSame($expectedSingle, strtolower($row['external_uuid']));
            }
        }

        $originalId = $laravel->table('laravel_name_uuid')->where('source_system', 'ab')->value('id');
        $laravel->table('laravel_name_uuid')->upsert(
            ['source_system' => 'ab', 'external_id' => 'c', 'name' => 'Updated'],
            ['source_system', 'external_id'],
            ['name'],
        );
        $this->assertSame(3, $laravel->table('laravel_name_uuid')->count());
        $this->assertSame('Updated', $laravel->table('laravel_name_uuid')->where('source_system', 'ab')->value('name'));
        $laravel->table('laravel_name_uuid')->where('source_system', 'ab')->update(['external_id' => 'new']);
        $updated = $laravel->selectOne("SELECT id, source_uuid FROM laravel_name_uuid WHERE source_system = 'ab'");
        $this->assertIsObject($updated);
        $updated = (array) $updated;
        $this->assertIsString($updated['source_uuid']);
        $this->assertSame($originalId, $updated['id']);
        $this->assertSame(Uuid::uuid5($namespace, '2:ab3:new')->toString(), strtolower($updated['source_uuid']));

        $laravelSchema->drop('laravel_name_uuid');
        $manager->dropTable('doctrine_name_uuid');
    }

    /** @param array<array-key, mixed> $values */
    protected function assertGeneratedValues(array $values, int $version, int $before, int $after): void
    {
        $this->assertCount(512, $values);
        $unique = [];
        foreach ($values as $value) {
            $this->assertIsString($value);
            $unique[strtolower($value)] = true;
            $this->assertMatchesRegularExpression("/^[0-9a-f]{8}-[0-9a-f]{4}-{$version}[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i", $value);
            if ($version === 1) {
                $this->assertSame(1, (int) hexdec($value[25]) & 1);
            }
            if ($version === 1 || $version === 7) {
                $date = Uuid::fromString($value)->getDateTime();
                $timestamp = (int) $date->format('Uv');
                $this->assertGreaterThanOrEqual($before - 1000, $timestamp);
                $this->assertLessThanOrEqual($after + 1000, $timestamp);
            }
        }

        $this->assertCount(512, $unique);
    }
}
