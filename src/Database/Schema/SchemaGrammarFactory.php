<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Schema\Contract\SchemaGrammarInterface;
use Careminate\Database\Schema\Exception\SchemaException;
use Careminate\Database\Schema\Grammar\MySqlGrammar;
use Careminate\Database\Schema\Grammar\SqliteGrammar;

final class SchemaGrammarFactory
{
    public static function create(
        string $driver
    ): SchemaGrammarInterface {
        return match ($driver) {
            'mysql' => new MySqlGrammar(),

            'sqlite' => new SqliteGrammar(),

            default => throw new SchemaException(
                'Unsupported schema database driver.'
            ),
        };
    }
}
