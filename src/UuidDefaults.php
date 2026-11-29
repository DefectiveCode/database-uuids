<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

use DomainException;

class UuidDefaults
{
    /** @var array<string, array<int, UuidDefault>> */
    protected array $defaults = [];

    public function register(string $driver, int $version, UuidDefault $default): void
    {
        $this->defaults[$driver][$version] = $default;
    }

    /** @return literal-string */
    public function expression(string $driver, string $serverVersion, int $version): string
    {
        $default = $this->defaults[$driver][$version]
            ?? throw new DomainException("No UUIDv{$version} column default is registered for {$driver}.");

        return $default->expression($serverVersion);
    }
}
