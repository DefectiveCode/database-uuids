<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

interface UuidDefault
{
    /** @return literal-string */
    public function expression(string $serverVersion): string;
}
