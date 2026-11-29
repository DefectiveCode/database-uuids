<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\Sqlite;

use DefectiveCode\DatabaseUuids\UuidNameGenerator;

class UuidV5 implements UuidNameGenerator
{
    public function selectSql(): string
    {
        return <<<'SQL'
            WITH hashed AS (
                SELECT sha1(CAST(unhex(replace(?, '-', '')) || CAST(? AS BLOB) AS BLOB)) AS h
            )
            SELECT substr(h, 1, 8) || '-' || substr(h, 9, 4) || '-5' || substr(h, 14, 3)
                || '-' || substr('89ab', 1 + ((instr('0123456789abcdef', lower(substr(h, 17, 1))) - 1) & 3), 1)
                || substr(h, 18, 3) || '-' || substr(h, 21, 12) AS uuid
            FROM hashed
            SQL;
    }
}
