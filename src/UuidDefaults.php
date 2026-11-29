<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

use Closure;
use DomainException;
use InvalidArgumentException;
use DefectiveCode\DatabaseUuids\Databases\MySql\UuidV1 as MySqlUuidV1;
use DefectiveCode\DatabaseUuids\Databases\MySql\UuidV4 as MySqlUuidV4;
use DefectiveCode\DatabaseUuids\Databases\MySql\UuidV7 as MySqlUuidV7;
use DefectiveCode\DatabaseUuids\Databases\Sqlite\UuidV1 as SqliteUuidV1;
use DefectiveCode\DatabaseUuids\Databases\Sqlite\UuidV4 as SqliteUuidV4;
use DefectiveCode\DatabaseUuids\Databases\Sqlite\UuidV7 as SqliteUuidV7;
use DefectiveCode\DatabaseUuids\Databases\MariaDb\UuidV1 as MariaDbUuidV1;
use DefectiveCode\DatabaseUuids\Databases\MariaDb\UuidV4 as MariaDbUuidV4;
use DefectiveCode\DatabaseUuids\Databases\MariaDb\UuidV7 as MariaDbUuidV7;
use DefectiveCode\DatabaseUuids\Databases\SqlServer\UuidV1 as SqlServerUuidV1;
use DefectiveCode\DatabaseUuids\Databases\SqlServer\UuidV4 as SqlServerUuidV4;
use DefectiveCode\DatabaseUuids\Databases\SqlServer\UuidV7 as SqlServerUuidV7;
use DefectiveCode\DatabaseUuids\Databases\PostgreSql\UuidV1 as PostgreSqlUuidV1;
use DefectiveCode\DatabaseUuids\Databases\PostgreSql\UuidV4 as PostgreSqlUuidV4;
use DefectiveCode\DatabaseUuids\Databases\PostgreSql\UuidV7 as PostgreSqlUuidV7;

class UuidDefaults
{
    public function makeV5(string $driver): UuidNameGenerator
    {
        return match ($driver) {
            'pgsql' => new Databases\PostgreSql\UuidV5,
            'mysql' => new Databases\MySql\UuidV5,
            'mariadb' => new Databases\MariaDb\UuidV5,
            'sqlsrv' => new Databases\SqlServer\UuidV5,
            'sqlite' => new Databases\Sqlite\UuidV5,
            default => throw new DomainException("No UUIDv5 generator is registered for {$driver}."),
        };
    }

    /**
     * @param  array<array-key, mixed>  $from
     * @param  Closure(string): string  $quoteColumn
     */
    public function generatedV5Expression(string $driver, string $namespace, array $from, Closure $quoteColumn): string
    {
        if (! preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $namespace)) {
            throw new InvalidArgumentException('UUIDv5 requires a canonical namespace UUID.');
        }

        if ($from === [] || ! array_is_list($from)) {
            throw new InvalidArgumentException('UUIDv5 requires one or more unqualified source column names.');
        }

        $columns = array_map(static function (mixed $name) use ($quoteColumn): string {
            if (! is_string($name) || ! preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name)) {
                throw new InvalidArgumentException('UUIDv5 requires unqualified source column names.');
            }

            return $quoteColumn($name);
        }, $from);

        return $this->makeV5($driver)->columnExpression("'{$namespace}'", $columns);
    }

    /** @var array<string, array<int, UuidDefault>> */
    protected array $defaults = [];

    protected const array BUILT_INS = [
        'pgsql' => [1 => PostgreSqlUuidV1::class, 4 => PostgreSqlUuidV4::class, 7 => PostgreSqlUuidV7::class],
        'mysql' => [1 => MySqlUuidV1::class, 4 => MySqlUuidV4::class, 7 => MySqlUuidV7::class],
        'mariadb' => [1 => MariaDbUuidV1::class, 4 => MariaDbUuidV4::class, 7 => MariaDbUuidV7::class],
        'sqlsrv' => [1 => SqlServerUuidV1::class, 4 => SqlServerUuidV4::class, 7 => SqlServerUuidV7::class],
        'sqlite' => [1 => SqliteUuidV1::class, 4 => SqliteUuidV4::class, 7 => SqliteUuidV7::class],
    ];

    public function register(string $driver, int $version, UuidDefault $default): void
    {
        $this->defaults[$driver][$version] = $default;
    }

    public function make(string $driver, int $version): UuidDefault
    {
        if (isset($this->defaults[$driver][$version])) {
            return $this->defaults[$driver][$version];
        }

        $class = self::BUILT_INS[$driver][$version]
            ?? throw new DomainException("No UUIDv{$version} column default is registered for {$driver}.");

        return new $class;
    }

    /** @return literal-string */
    public function expression(string $driver, string $serverVersion, int $version): string
    {
        return $this->make($driver, $version)->expression($serverVersion);
    }
}
