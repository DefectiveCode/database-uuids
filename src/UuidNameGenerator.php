<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

interface UuidNameGenerator
{
    /** @return literal-string */
    public function selectSql(): string;
}
