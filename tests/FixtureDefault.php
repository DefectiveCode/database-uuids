<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids\Tests;

use DefectiveCode\DatabaseUuids\UuidDefault;

class FixtureDefault implements UuidDefault
{
    public function expression(string $serverVersion): string
    {
        return "(lower('FIXTURE-ID'))";
    }
}
