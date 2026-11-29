<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Tests;

use InvalidArgumentException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Orchestra\Testbench\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use DefectiveCode\DatabaseUuids\Doctrine\DoctrineUuidSchema;
use DefectiveCode\DatabaseUuids\Laravel\DatabaseUuidsServiceProvider;

class UuidV7Test extends TestCase
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [DatabaseUuidsServiceProvider::class];
    }

    public function testDatabaseGeneratesUuidV7DefaultsForBothFrameworks(): void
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
                'driverOptions' => $driver === 'sqlsrv' ? ['TrustServerCertificate' => '1'] : [],
            ]);
        $manager = $doctrine->createSchemaManager();
        $laravelSchema = $laravel->getSchemaBuilder();
        $laravelSchema->dropIfExists('laravel_v7');

        if ($manager->tablesExist(['doctrine_v7'])) {
            $manager->dropTable('doctrine_v7');
        }

        $laravelSchema->create('laravel_v7', function (Blueprint $table): void {
            $table->__call('primaryUuid', []);
            $table->__call('generatedUuid', ['public_id']);
            $table->integer('marker');
        });
        $schema = new Schema;
        $table = $schema->createTable('doctrine_v7');
        $uuids = new DoctrineUuidSchema($doctrine, new UuidDefaults);
        $uuids->primaryUuid($table);
        $uuids->generatedUuid($table, 'public_id');
        $table->addColumn('marker', 'integer');
        $manager->createTable($table);

        $before = (int) floor(microtime(true) * 1000);
        $values = implode(', ', array_fill(0, 512, '(1)'));
        $laravel->statement('INSERT INTO laravel_v7 (marker) VALUES '.$values);
        $doctrine->executeStatement('INSERT INTO doctrine_v7 (marker) VALUES '.$values);
        $after = (int) ceil(microtime(true) * 1000);

        $this->assertGeneratedValues($laravel->table('laravel_v7')->pluck('id')->all(), $before, $after);
        $this->assertGeneratedValues($laravel->table('laravel_v7')->pluck('public_id')->all(), $before, $after);
        $this->assertGeneratedValues($doctrine->fetchFirstColumn('SELECT id FROM doctrine_v7'), $before, $after);
        $this->assertGeneratedValues($doctrine->fetchFirstColumn('SELECT public_id FROM doctrine_v7'), $before, $after);

        $explicit = '01890a5d-ac96-774b-9a8a-85e4f16cf9fc';
        $laravel->insert('INSERT INTO laravel_v7 (id, marker) VALUES (?, 2)', [$explicit]);
        $doctrine->insert('doctrine_v7', ['id' => $explicit, 'marker' => 2]);
        $laravelId = $laravel->table('laravel_v7')->where('marker', 2)->value('id');
        $doctrineId = $doctrine->fetchOne('SELECT id FROM doctrine_v7 WHERE marker = 2');
        $this->assertIsString($laravelId);
        $this->assertIsString($doctrineId);
        $this->assertSame($explicit, strtolower($laravelId));
        $this->assertSame($explicit, strtolower($doctrineId));

        if ($driver === 'mariadb') {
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

    /** @param array<array-key, mixed> $values */
    protected function assertGeneratedValues(array $values, int $before, int $after): void
    {
        $this->assertCount(512, $values);
        $unique = [];
        foreach ($values as $value) {
            $this->assertIsString($value);
            $unique[strtolower($value)] = true;
            $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value);
            $timestamp = hexdec(str_replace('-', '', substr($value, 0, 13)));
            $this->assertGreaterThanOrEqual($before - 1000, $timestamp);
            $this->assertLessThanOrEqual($after + 1000, $timestamp);
        }

        $this->assertCount(512, $unique);
    }
}
