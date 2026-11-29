<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\MySql;

use DomainException;
use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV7 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        if (str_contains(strtolower($serverVersion), 'mariadb')) {
            throw new DomainException('Configure the mariadb driver to generate UUIDv7 on MariaDB.');
        }

        return <<<'SQL'
            (LOWER(CONCAT(
                LEFT(LPAD(HEX(TIMESTAMPDIFF(MICROSECOND, '1970-01-01', UTC_TIMESTAMP(3)) DIV 1000), 12, '0'), 8),
                '-', RIGHT(LPAD(HEX(TIMESTAMPDIFF(MICROSECOND, '1970-01-01', UTC_TIMESTAMP(3)) DIV 1000), 12, '0'), 4),
                '-7', LEFT(HEX(RANDOM_BYTES(2)), 3),
                '-', HEX(8 | (ORD(RANDOM_BYTES(1)) & 3)), LEFT(HEX(RANDOM_BYTES(2)), 3),
                '-', HEX(RANDOM_BYTES(6))
            )))
            SQL;
    }
}
