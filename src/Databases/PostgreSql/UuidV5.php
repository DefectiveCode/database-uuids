<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Databases\PostgreSql;

use DefectiveCode\DatabaseUuids\UuidNameGenerator;

class UuidV5 implements UuidNameGenerator
{
    public function selectSql(): string
    {
        return 'SELECT uuid_generate_v5(CAST(? AS uuid), CAST(? AS text)) AS uuid';
    }

    public function columnExpression(string $namespace, array $columns): string
    {
        $name = count($columns) === 1 ? $columns[0] : implode(' || ', array_map(
            static fn (string $column): string => "octet_length({$column})::text || ':' || {$column}",
            $columns,
        ));

        return "uuid_generate_v5(CAST({$namespace} AS uuid), {$name})";
    }
}
