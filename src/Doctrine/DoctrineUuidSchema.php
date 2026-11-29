<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Doctrine;

use DomainException;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use Doctrine\DBAL\Platforms\SQLServerPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;

class DoctrineUuidSchema
{
    public function __construct(
        protected Connection $connection,
        protected UuidDefaults $defaults,
    ) {}

    public function primaryUuid(Table $table, string $column = 'id', int $version = 7): void
    {
        $this->generatedUuid($table, $column, $version);
        $table->setPrimaryKey([$column]);
    }

    public function uuid(Table $table, string $column, bool $nullable = false): Column
    {
        return $table->addColumn($column, Types::GUID, ['notnull' => ! $nullable]);
    }

    /** @param array<string, mixed> $options */
    public function foreignUuid(
        Table $table,
        string $column,
        string $foreignTable,
        string $foreignColumn = 'id',
        bool $nullable = false,
        array $options = [],
    ): void {
        $this->uuid($table, $column, $nullable);
        $table->addForeignKeyConstraint($foreignTable, [$column], [$foreignColumn], $options);
    }

    public function generatedUuid(Table $table, string $column, int $version = 7): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $driver = match (true) {
            $platform instanceof PostgreSQLPlatform => 'pgsql',
            $platform instanceof MySQLPlatform => 'mysql',
            $platform instanceof SQLServerPlatform => 'sqlsrv',
            $platform instanceof SQLitePlatform => 'sqlite',
            default => throw new DomainException('Unsupported Doctrine platform: '.$platform::class),
        };

        $expression = $this->defaults->expression($driver, $this->connection->getServerVersion(), $version);
        $type = $platform->getGuidTypeDeclarationSQL([]);

        $table->addColumn($column, Types::GUID, [
            'columnDefinition' => "{$type} NOT NULL DEFAULT {$expression}",
        ]);
    }
}
