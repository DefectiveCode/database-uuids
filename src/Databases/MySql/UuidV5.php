<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\MySql;

use DefectiveCode\DatabaseUuids\CompiledUuidV5;

class UuidV5 extends CompiledUuidV5
{
    protected function hashSql(): string
    {
        return "SHA1(CONCAT(UNHEX(REPLACE(CAST({namespace} AS CHAR), '-', '')), CAST(CONVERT({name} USING utf8mb4) AS BINARY)))";
    }

    protected function formatSql(): string
    {
        return <<<'SQL'
            CONCAT(
                LEFT({hash}, 8), '-', SUBSTRING({hash}, 9, 4), '-5', SUBSTRING({hash}, 14, 3),
                '-', SUBSTRING('89ab', 1 + (CONV(SUBSTRING({hash}, 17, 1), 16, 10) & 3), 1), SUBSTRING({hash}, 18, 3),
                '-', SUBSTRING({hash}, 21, 12)
            )
            SQL;
    }

    protected function nameSql(array $columns): string
    {
        return 'CONCAT('.implode(', ', array_map(
            static fn (string $column): string => "OCTET_LENGTH(CONVERT({$column} USING utf8mb4)), ':', CONVERT({$column} USING utf8mb4)",
            $columns,
        )).')';
    }
}
