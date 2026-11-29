<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

use DomainException;

readonly class UuidV7 implements UuidDefault
{
    public function __construct(protected string $driver) {}

    public static function postgresRevision1(): SqlScript
    {
        return new SqlScript([
            'CREATE SCHEMA IF NOT EXISTS database_uuids',
            <<<'SQL'
                CREATE OR REPLACE FUNCTION database_uuids.v7() RETURNS uuid
                LANGUAGE sql VOLATILE SET search_path = pg_catalog
                RETURN (
                    lpad(to_hex(floor(extract(epoch FROM clock_timestamp()) * 1000)::bigint), 12, '0')
                    || '7' || substr(gen_random_uuid()::text, 16)
                )::uuid
                SQL,
        ], ['DROP FUNCTION database_uuids.v7()']);
    }

    public static function postgresRevision2(): SqlScript
    {
        return new SqlScript([
            'CREATE SCHEMA IF NOT EXISTS database_uuids',
            <<<'SQL'
                CREATE OR REPLACE FUNCTION database_uuids.v7() RETURNS uuid
                LANGUAGE sql VOLATILE
                RETURN pg_catalog.uuidv7()
                SQL,
        ], ['DROP FUNCTION database_uuids.v7()']);
    }

    public function expression(string $serverVersion): string
    {
        if ($this->driver === 'mysql' && str_contains(strtolower($serverVersion), 'mariadb')) {
            throw new DomainException('MariaDB is not supported by the MySQL UUIDv7 default.');
        }

        return match ($this->driver) {
            'pgsql' => 'database_uuids.v7()',
            'mysql' => <<<'SQL'
                (LOWER(CONCAT(
                    LEFT(LPAD(HEX(TIMESTAMPDIFF(MICROSECOND, '1970-01-01', UTC_TIMESTAMP(3)) DIV 1000), 12, '0'), 8),
                    '-', RIGHT(LPAD(HEX(TIMESTAMPDIFF(MICROSECOND, '1970-01-01', UTC_TIMESTAMP(3)) DIV 1000), 12, '0'), 4),
                    '-7', LEFT(HEX(RANDOM_BYTES(2)), 3),
                    '-', HEX(8 | (ORD(RANDOM_BYTES(1)) & 3)), LEFT(HEX(RANDOM_BYTES(2)), 3),
                    '-', HEX(RANDOM_BYTES(6))
                )))
                SQL,
            'sqlite' => <<<'SQL'
                (lower(
                    substr(printf('%012x', CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)), 1, 8)
                    || '-' || substr(printf('%012x', CAST(strftime('%s', 'now') AS INTEGER) * 1000 + CAST(substr(strftime('%f', 'now'), 4) AS INTEGER)), 9, 4)
                    || '-7' || substr(hex(randomblob(2)), 1, 3)
                    || '-' || substr('89ab', 1 + (random() & 3), 1) || substr(hex(randomblob(2)), 1, 3)
                    || '-' || hex(randomblob(6))
                ))
                SQL,
            'sqlsrv' => <<<'SQL'
                (CONVERT(uniqueidentifier, STUFF(STUFF(CONCAT(
                    CONVERT(char(12), CONVERT(binary(6), DATEDIFF_BIG(millisecond, '19700101', SYSUTCDATETIME())), 2),
                    '7', SUBSTRING(CONVERT(char(36), NEWID()), 16, 21)
                ), 9, 0, '-'), 14, 0, '-')))
                SQL,
            default => throw new DomainException("No UUIDv7 column default is registered for {$this->driver}."),
        };
    }
}
