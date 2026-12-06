<?php

declare(strict_types=1);

namespace Careminate\Database\Query;

use Careminate\Database\Query\Contract\GrammarInterface;
use Careminate\Database\Query\Exception\QueryBuilderException;
use Careminate\Database\Query\Grammar\MySqlGrammar;
use Careminate\Database\Query\Grammar\SqliteGrammar;

final class GrammarFactory
{
    public static function create(
        string $driver
    ): GrammarInterface {
        return match ($driver) {
            'mysql' => new MySqlGrammar(),
            'sqlite' => new SqliteGrammar(),

            default => throw new QueryBuilderException(
                'Unsupported query grammar driver.'
            ),
        };
    }
}
