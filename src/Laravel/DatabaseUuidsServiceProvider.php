<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Laravel;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use DefectiveCode\DatabaseUuids\UuidDefaults;

class DatabaseUuidsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(UuidDefaults::class);
    }

    public function boot(UuidDefaults $defaults): void
    {
        Blueprint::macro('primaryUuid', function (string $column = 'id', int $version = 7) use ($defaults): void {
            /** @var Blueprint $this */
            $connection = $this->connection;
            $expression = $defaults->expression($connection->getDriverName(), $connection->getServerVersion(), $version);

            $this->uuid($column)->default(new Expression($expression));
            $this->primary($column);
        });
    }
}
