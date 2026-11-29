<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\MySql;

use DomainException;
use DefectiveCode\DatabaseUuids\UuidDefault;

class UuidV4 implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        if (str_contains(strtolower($serverVersion), 'mariadb')) {
            throw new DomainException('Configure the mariadb driver to generate UUIDv4 on MariaDB.');
        }

        return <<<'SQL'
            (LOWER(CONCAT(
                HEX(RANDOM_BYTES(4)), '-', HEX(RANDOM_BYTES(2)),
                '-4', LEFT(HEX(RANDOM_BYTES(2)), 3),
                '-', HEX(8 | (ORD(RANDOM_BYTES(1)) & 3)), LEFT(HEX(RANDOM_BYTES(2)), 3),
                '-', HEX(RANDOM_BYTES(6))
            )))
            SQL;
    }
}
