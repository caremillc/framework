<?php

declare(strict_types=1);

namespace Careminate\Database\Query\Grammar;

final class MySqlGrammar extends AbstractGrammar
{
    protected function quote(
        string $identifier
    ): string {
        return '`' . $identifier . '`';
    }

    protected function unlimitedLimit(): string
    {
        return '18446744073709551615';
    }
}
