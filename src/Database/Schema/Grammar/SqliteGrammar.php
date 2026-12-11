<?php

declare(strict_types=1);

namespace Careminate\Database\Schema\Grammar;

use Careminate\Database\Query\CompiledQuery;
use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Schema\ColumnDefinition;
use Careminate\Database\Schema\ColumnType;
use Careminate\Database\Schema\Identifier;

final class SqliteGrammar extends AbstractGrammar
{
    protected function quoteCharacter(): string
    {
        return '"';
    }

    protected function columnType(
        ColumnDefinition $column
    ): string {
        return match ($column->type) {
            ColumnType::Integer,
            ColumnType::BigInteger => 'INTEGER',

            ColumnType::String =>
            'VARCHAR(' . $column->length . ')',

            ColumnType::Text => 'TEXT',

            ColumnType::Boolean => 'INTEGER',

            ColumnType::Decimal =>
            'DECIMAL('
                . $column->precision
                . ', '
                . $column->scale
                . ')',

            ColumnType::Date => 'DATE',

            ColumnType::DateTime,
            ColumnType::Timestamp => 'DATETIME',

            ColumnType::Binary => 'BLOB',
        };
    }

    protected function autoIncrementColumn(
        ColumnDefinition $column
    ): string {
        return $this->quote($column->name)
            . ' INTEGER PRIMARY KEY AUTOINCREMENT'
            . $this->columnChecks($column);
    }

    protected function inlinePrimaryKey(
        Blueprint $blueprint
    ): bool {
        foreach ($blueprint->columns() as $column) {
            if ($column->isAutoIncrement()) {
                return true;
            }
        }

        return false;
    }

    protected function columnChecks(
        ColumnDefinition $column
    ): string {
        $name = $this->quote($column->name);

        $sql = '';

        if ($column->isUnsigned()) {
            $sql .= ' CHECK ('
                . $name
                . ' >= 0)';
        }

        if ($column->type === ColumnType::Boolean) {
            $sql .= ' CHECK ('
                . $name
                . ' IN (0, 1))';
        }

        return $sql;
    }

    public function compileHasTable(
        string $table
    ): CompiledQuery {
        return new CompiledQuery(
            'SELECT COUNT(*)
FROM sqlite_master
WHERE type = ?
AND name = ?',
            [
                'table',
                Identifier::validate($table),
            ]
        );
    }

    public function compileColumns(
        string $table
    ): CompiledQuery {
        return new CompiledQuery(
            'PRAGMA table_info('
                . $this->quote($table)
                . ')'
        );
    }
}
