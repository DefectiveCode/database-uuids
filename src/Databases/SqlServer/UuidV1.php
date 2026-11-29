<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\SqlServer;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV1 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return <<<'SQL'
            (CONVERT(uniqueidentifier, CONCAT(
                RIGHT(CONVERT(char(16), CONVERT(binary(8), DATEDIFF_BIG(nanosecond, '19700101', SYSUTCDATETIME()) / 100 + CAST(122192928000000000 AS bigint)), 2), 8),
                '-', SUBSTRING(CONVERT(char(16), CONVERT(binary(8), DATEDIFF_BIG(nanosecond, '19700101', SYSUTCDATETIME()) / 100 + CAST(122192928000000000 AS bigint)), 2), 5, 4),
                '-1', SUBSTRING(CONVERT(char(16), CONVERT(binary(8), DATEDIFF_BIG(nanosecond, '19700101', SYSUTCDATETIME()) / 100 + CAST(122192928000000000 AS bigint)), 2), 2, 3),
                '-', SUBSTRING(CONVERT(char(36), NEWID()), 20, 4),
                '-', SUBSTRING(CONVERT(char(36), NEWID()), 25, 1),
                SUBSTRING('13579bdf', 1 + (CONVERT(int, CRYPT_GEN_RANDOM(1)) & 7), 1),
                SUBSTRING(CONVERT(char(36), NEWID()), 27, 10)
            )))
            SQL;
    }
}
