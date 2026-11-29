<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\Sqlite;

use DefectiveCode\DatabaseUuids\CompiledUuidV5;

class UuidV5 extends CompiledUuidV5
{
    protected function hashSql(): string
    {
        return "sha1(CAST(unhex(replace({namespace}, '-', '')) || CAST({name} AS BLOB) AS BLOB))";
    }

    protected function formatSql(): string
    {
        return <<<'SQL'
            substr({hash}, 1, 8) || '-' || substr({hash}, 9, 4) || '-5' || substr({hash}, 14, 3)
                || '-' || substr('89ab', 1 + ((instr('0123456789abcdef', lower(substr({hash}, 17, 1))) - 1) & 3), 1)
                || substr({hash}, 18, 3) || '-' || substr({hash}, 21, 12)
            SQL;
    }

    protected function nameSql(array $columns): string
    {
        return '('.implode(' || ', array_map(
            static fn (string $column): string => "length(CAST({$column} AS BLOB)) || ':' || {$column}",
            $columns,
        )).')';
    }
}
