<?php

declare(strict_types=1);

namespace DefectiveCode\DatabaseUuids;

use Closure;

readonly class SqlScript
{
    /**
     * @param  list<string>  $up
     * @param  list<string>  $down
     */
    public function __construct(
        protected array $up,
        protected array $down,
    ) {}

    public function replacing(self $previous): self
    {
        return new self($this->up, $previous->up);
    }

    /** @param Closure(string): mixed $execute */
    public function install(Closure $execute): void
    {
        foreach ($this->up as $statement) {
            $execute($statement);
        }
    }

    /** @param Closure(string): mixed $execute */
    public function uninstall(Closure $execute): void
    {
        foreach ($this->down as $statement) {
            $execute($statement);
        }
    }
}
