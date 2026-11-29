<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\Sqlite;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV7 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return <<<'SQL'
            (lower(
                substr(printf('%012x', CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)), 1, 8)
                || '-' || substr(printf('%012x', CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)), 9, 4)
                || '-7' || substr(hex(randomblob(2)), 1, 3)
                || '-' || substr('89ab', 1 + (random() & 3), 1) || substr(hex(randomblob(2)), 1, 3)
                || '-' || hex(randomblob(6))
            ))
            SQL;
    }
}
