<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\MySql;

use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV1 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return <<<'SQL'
            (LOWER(CONCAT(
                LEFT(UUID(), 24),
                LPAD(HEX(ORD(RANDOM_BYTES(1)) | 1), 2, '0'),
                HEX(RANDOM_BYTES(5))
            )))
            SQL;
    }
}
