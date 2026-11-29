<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\Sqlite;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV4 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return <<<'SQL'
            (lower(
                hex(randomblob(4)) || '-' || hex(randomblob(2))
                || '-4' || substr(hex(randomblob(2)), 1, 3)
                || '-' || substr('89ab', 1 + (random() & 3), 1) || substr(hex(randomblob(2)), 1, 3)
                || '-' || hex(randomblob(6))
            ))
            SQL;
    }
}
