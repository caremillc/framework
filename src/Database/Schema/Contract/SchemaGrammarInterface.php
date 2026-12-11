<?php

declare(strict_types=1);

namespace Careminate\Database\Schema\Contract;

use Careminate\Database\Query\CompiledQuery;
use Careminate\Database\Schema\Blueprint;

interface SchemaGrammarInterface
{
    /**
     * @return non-empty-list<string>
     */
    public function compileCreate(
        Blueprint $blueprint
    ): array;

    public function compileDrop(
        string $table,
        bool $ifExists = false
    ): string;

    public function compileRename(
        string $from,
        string $to
    ): string;

    public function compileHasTable(
        string $table
    ): CompiledQuery;

    public function compileColumns(
        string $table
    ): CompiledQuery;
}
