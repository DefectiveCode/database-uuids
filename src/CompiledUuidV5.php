<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

abstract class CompiledUuidV5 implements UuidNameGenerator
{
    /** @return literal-string */
    abstract protected function hashSql(): string;

    /** @return literal-string */
    abstract protected function formatSql(): string;

    /** @param non-empty-list<string> $columns */
    abstract protected function nameSql(array $columns): string;

    public function selectSql(): string
    {
        $hash = strtr($this->hashSql(), ['{namespace}' => '?', '{name}' => '?']);
        $uuid = str_replace('{hash}', 'digest', $this->formatSql());

        return "WITH hashed AS (SELECT {$hash} AS digest) SELECT {$uuid} AS uuid FROM hashed";
    }

    public function columnExpression(string $namespace, array $columns): string
    {
        $name = count($columns) === 1 ? $columns[0] : $this->nameSql($columns);
        $hash = strtr($this->hashSql(), ['{namespace}' => $namespace, '{name}' => $name]);

        return str_replace('{hash}', $hash, $this->formatSql());
    }
}
