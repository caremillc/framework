<?php

declare(strict_types=1);

namespace Careminate\Database\Query\Grammar;

final class SqliteGrammar extends AbstractGrammar
{
    protected function quote(
        string $identifier
    ): string {
        return '"' . $identifier . '"';
    }

    protected function unlimitedLimit(): string
    {
        return '-1';
    }
}
