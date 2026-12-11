<?php

declare(strict_types=1);

namespace Careminate\Database\Schema\Grammar;

use Careminate\Database\Query\CompiledQuery;
use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Schema\ColumnDefinition;
use Careminate\Database\Schema\ColumnType;
use Careminate\Database\Schema\Identifier;
use Careminate\Database\Schema\IndexDefinition;

final class MySqlGrammar extends AbstractGrammar
{
    protected function quoteCharacter(): string
    {
        return '`';
    }

    protected function columnType(
        ColumnDefinition $column
    ): string {
        return match ($column->type) {
            ColumnType::Integer => 'INT',

            ColumnType::BigInteger => 'BIGINT',

            ColumnType::String =>
                'VARCHAR(' . $column->length . ')',

            ColumnType::Text => 'TEXT',

            ColumnType::Boolean => 'TINYINT(1)',

            ColumnType::Decimal =>
                'DECIMAL('
                . $column->precision
                . ', '
                . $column->scale
                . ')',

            ColumnType::Date => 'DATE',

            ColumnType::DateTime => 'DATETIME',

            ColumnType::Timestamp => 'TIMESTAMP',

            ColumnType::Binary => 'BLOB',
        };
    }

    protected function unsignedModifier(
        ColumnDefinition $column
    ): string {
        return $column->isUnsigned()
            ? ' UNSIGNED'
            : '';
    }

    protected function autoIncrementColumn(
        ColumnDefinition $column
    ): string {
        return $this->quote($column->name)
            . ' '
            . $this->columnType($column)
            . $this->unsignedModifier($column)
            . ' NOT NULL AUTO_INCREMENT';
    }

    protected function inlinePrimaryKey(
        Blueprint $blueprint
    ): bool {
        return false;
    }

    protected function inlineIndex(
        IndexDefinition $index
    ): string {
        return ($index->unique ? 'UNIQUE ' : '')
            . 'KEY '
            . $this->quote($index->name)
            . ' ('
            . $this->quoteColumns($index->columns)
            . ')';
    }

    protected function tableSuffix(): string
    {
        return ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    }

    public function compileHasTable(
        string $table
    ): CompiledQuery {
        return new CompiledQuery(
            'SELECT COUNT(*)
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
             AND table_type = ?
             AND table_name = ?',
            [
                'BASE TABLE',
                Identifier::validate($table),
            ]
        );
    }

    public function compileColumns(
        string $table
    ): CompiledQuery {
        return new CompiledQuery(
            'SELECT COLUMN_NAME AS name
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
             AND table_name = ?
             ORDER BY ORDINAL_POSITION',
            [Identifier::validate($table)]
        );
    }
}
