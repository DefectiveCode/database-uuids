<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Laravel;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use DefectiveCode\DatabaseUuids\UuidDefaults;
use Illuminate\Database\Schema\ColumnDefinition;

class DatabaseUuidsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(UuidDefaults::class);
    }

    public function boot(UuidDefaults $defaults): void
    {
        Blueprint::macro('generatedUuidV5', function (string $column, string $namespace, array $from) use ($defaults): ColumnDefinition {
            /** @var Blueprint $this */
            $driver = $this->connection->getDriverName();
            $expression = $defaults->generatedV5Expression($driver, $namespace, $from, $this->grammar->wrap(...));

            return $driver === 'sqlsrv'
                ? $this->computed($column, $expression)->persisted()
                : $this->uuid($column)->storedAs($expression);
        });

        Blueprint::macro('generatedUuid', function (string $column, int $version = 7) use ($defaults): ColumnDefinition {
            /** @var Blueprint $this */
            $connection = $this->connection;
            $expression = $defaults->expression($connection->getDriverName(), $connection->getServerVersion(), $version);

            return $this->uuid($column)->default(new Expression($expression));
        });

        Blueprint::macro('primaryUuid', function (string $column = 'id', int $version = 7): void {
            /** @var Blueprint $this */
            $this->__call('generatedUuid', [$column, $version]);
            $this->primary($column);
        });
    }
}
