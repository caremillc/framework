<?php

declare(strict_types=1);

namespace Careminate\Database\Query\Contract;

interface GrammarInterface
{
    public function table(string $table): string;

    public function column(
        string $column,
        bool $allowWildcard = false
    ): string;

    public function operator(string $operator): string;

    public function direction(string $direction): string;

    public function limitOffset(
        ?int $limit,
        ?int $offset
    ): string;
}
