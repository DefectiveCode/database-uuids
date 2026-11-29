<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\SqlServer;

use DefectiveCode\DatabaseUuids\CompiledUuidV5;

class UuidV5 extends CompiledUuidV5
{
    public function columnExpression(string $namespace, array $columns): string
    {
        $expression = parent::columnExpression($namespace, $columns);

        return "CONVERT(uniqueidentifier, {$expression})";
    }

    protected function hashSql(): string
    {
        return <<<'SQL'
            CONVERT(char(40), HASHBYTES('SHA1',
                CONVERT(binary(16), REPLACE(CAST({namespace} AS varchar(36)), '-', ''), 2)
                + CONVERT(varbinary(max), CONVERT(varchar(max), CAST({name} AS nvarchar(max)) COLLATE Latin1_General_100_CI_AS_SC_UTF8))
            ), 2)
            SQL;
    }

    protected function formatSql(): string
    {
        return <<<'SQL'
            LOWER(CONCAT(
                LEFT({hash}, 8), '-', SUBSTRING({hash}, 9, 4), '-5', SUBSTRING({hash}, 14, 3),
                '-', SUBSTRING('89ab', 1 + (CHARINDEX(SUBSTRING({hash}, 17, 1), '0123456789ABCDEF') - 1 & 3), 1),
                SUBSTRING({hash}, 18, 3), '-', SUBSTRING({hash}, 21, 12)
            ))
            SQL;
    }

    protected function nameSql(array $columns): string
    {
        return 'CONCAT('.implode(', ', array_map(
            static fn (string $column): string => "DATALENGTH(CONVERT(varchar(max), CAST({$column} AS nvarchar(max)) COLLATE Latin1_General_100_CI_AS_SC_UTF8)), N':', {$column}",
            $columns,
        )).')';
    }
}
