<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\PostgreSql;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV7 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return 'pg_catalog.uuidv7()';
    }
}
