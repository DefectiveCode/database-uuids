<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\MariaDb;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV4 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return 'UUID_v4()';
    }
}
