<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\MySql;

use DefectiveCode\DatabaseUuids\UuidNameGenerator;

class UuidV5 implements UuidNameGenerator
{
    public function selectSql(): string
    {
        return <<<'SQL'
            WITH hashed AS (
                SELECT SHA1(CONCAT(UNHEX(REPLACE(CAST(? AS CHAR), '-', '')), CAST(CONVERT(? USING utf8mb4) AS BINARY))) AS h
            )
            SELECT CONCAT(
                LEFT(h, 8), '-', SUBSTRING(h, 9, 4), '-5', SUBSTRING(h, 14, 3),
                '-', SUBSTRING('89ab', 1 + (CONV(SUBSTRING(h, 17, 1), 16, 10) & 3), 1), SUBSTRING(h, 18, 3),
                '-', SUBSTRING(h, 21, 12)
            ) AS uuid
            FROM hashed
            SQL;
    }
}
