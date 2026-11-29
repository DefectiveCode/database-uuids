<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\PostgreSql;

use DefectiveCode\DatabaseUuids\UuidNameGenerator;

class UuidV5 implements UuidNameGenerator
{
    public function selectSql(): string
    {
        return 'SELECT uuid_generate_v5(CAST(? AS uuid), CAST(? AS text)) AS uuid';
    }
}
