<?php

namespace App\Services\IntegrityChecks;

interface IntegrityCheckInterface
{
    public function id(): string;

    public function title(): string;

    public function severity(): string;

    public function description(): string;

    public function status(): string;

    public function count(): int;

    /**
     * Returns at most $limit non-personal identifier rows.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sample(int $limit = 50): array;
}
