<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

use DomainException;
use DefectiveCode\DatabaseUuids\Databases\MySql\UuidV7 as MySqlUuidV7;
use DefectiveCode\DatabaseUuids\Databases\Sqlite\UuidV7 as SqliteUuidV7;
use DefectiveCode\DatabaseUuids\Databases\MariaDb\UuidV7 as MariaDbUuidV7;
use DefectiveCode\DatabaseUuids\Databases\SqlServer\UuidV7 as SqlServerUuidV7;
use DefectiveCode\DatabaseUuids\Databases\PostgreSql\UuidV7 as PostgreSqlUuidV7;

class UuidDefaults
{
    /** @var array<string, array<int, UuidDefault>> */
    protected array $defaults = [];

    protected const array BUILT_INS = [
        'pgsql' => [7 => PostgreSqlUuidV7::class],
        'mysql' => [7 => MySqlUuidV7::class],
        'mariadb' => [7 => MariaDbUuidV7::class],
        'sqlsrv' => [7 => SqlServerUuidV7::class],
        'sqlite' => [7 => SqliteUuidV7::class],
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
