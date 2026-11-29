<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\Sqlite;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV1 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return <<<'SQL'
            (lower(printf('%08x-%04x-1%03x-%04x-%02x%s',
                ((CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)) * 10000 + 122192928000000000) & 4294967295,
                (((CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)) * 10000 + 122192928000000000) >> 32) & 65535,
                (((CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)) * 10000 + 122192928000000000) >> 48) & 4095,
                32768 | (random() & 16383),
                (random() & 255) | 1,
                hex(randomblob(5))
            )))
            SQL;
    }
}
