<?php

declare(strict_types=1);

namespace Careminate\Database\Schema\Contract;

use Careminate\Database\Schema\Blueprint;
use Closure;

interface SchemaBuilderInterface
{
    /**
     * @param Closure(Blueprint): void $definition
     */
    public function create(
        string $table,
        Closure $definition
    ): void;

    /**
     * @param Closure(Blueprint): void $definition
     *
     * @return non-empty-list<string>
     */
    public function compileCreate(
        string $table,
        Closure $definition
    ): array;

    public function hasTable(
        string $table
    ): bool;

    public function hasColumn(
        string $table,
        string $column
    ): bool;

    /**
     * @return list<string>
     */
    public function columns(
        string $table
    ): array;

    public function drop(
        string $table
    ): void;

    public function dropIfExists(
        string $table
    ): void;

    public function rename(
        string $from,
        string $to
    ): void;
}
