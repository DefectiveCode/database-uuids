<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\SqlServer;

use DefectiveCode\DatabaseUuids\UuidNameGenerator;

class UuidV5 implements UuidNameGenerator
{
    public function selectSql(): string
    {
        return <<<'SQL'
            WITH hashed AS (
                SELECT CONVERT(char(40), HASHBYTES('SHA1',
                    CONVERT(binary(16), REPLACE(CAST(? AS varchar(36)), '-', ''), 2)
                    + CONVERT(varbinary(max), CONVERT(varchar(max), CAST(? AS nvarchar(max)) COLLATE Latin1_General_100_CI_AS_SC_UTF8))
                ), 2) AS h
            )
            SELECT LOWER(CONCAT(
                LEFT(h, 8), '-', SUBSTRING(h, 9, 4), '-5', SUBSTRING(h, 14, 3),
                '-', SUBSTRING('89ab', 1 + (CHARINDEX(SUBSTRING(h, 17, 1), '0123456789ABCDEF') - 1 & 3), 1),
                SUBSTRING(h, 18, 3), '-', SUBSTRING(h, 21, 12)
            )) AS uuid
            FROM hashed
            SQL;
    }
}
