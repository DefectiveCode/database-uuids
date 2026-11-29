<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

interface UuidNameGenerator
{
    public function selectSql(): string;

    /** @param non-empty-list<string> $columns */
    public function columnExpression(string $namespace, array $columns): string;
}
