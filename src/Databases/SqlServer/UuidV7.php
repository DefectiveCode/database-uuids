<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\SqlServer;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV7 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return <<<'SQL'
            (CONVERT(uniqueidentifier, STUFF(STUFF(CONCAT(
                CONVERT(char(12), CONVERT(binary(6), DATEDIFF_BIG(millisecond, '19700101', SYSUTCDATETIME())), 2),
                '7', SUBSTRING(CONVERT(char(36), NEWID()), 16, 21)
            ), 9, 0, '-'), 14, 0, '-')))
            SQL;
    }
}
