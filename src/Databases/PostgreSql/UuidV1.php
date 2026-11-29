<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\PostgreSql;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV1 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return 'uuid_generate_v1mc()';
    }
}
