<?php

declare(strict_types=1);

namespace Careminate\Database\Schema\Grammar;

use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Schema\ColumnDefinition;
use Careminate\Database\Schema\ColumnType;
use Careminate\Database\Schema\Contract\SchemaGrammarInterface;
use Careminate\Database\Schema\Exception\SchemaException;
use Careminate\Database\Schema\ForeignKeyDefinition;
use Careminate\Database\Schema\Identifier;
use Careminate\Database\Schema\IndexDefinition;

abstract class AbstractGrammar implements SchemaGrammarInterface
{
    abstract protected function quoteCharacter(): string;

    abstract protected function columnType(
        ColumnDefinition $column
    ): string;

    abstract protected function autoIncrementColumn(
        ColumnDefinition $column
    ): string;

    abstract protected function inlinePrimaryKey(
        Blueprint $blueprint
    ): bool;

    public function quote(
        string $identifier
    ): string {
        return $this->quoteCharacter()
            . Identifier::validate($identifier)
            . $this->quoteCharacter();
    }

    /**
     * @return non-empty-list<string>
     */
    public function compileCreate(
        Blueprint $blueprint
    ): array {
        $blueprint->validate();

        $definitions = [];

        foreach ($blueprint->columns() as $column) {
            $definitions[] = $this->compileColumn(
                $column
            );
        }

        $primary = $blueprint->primaryColumns();

        if (
            $primary !== []
            && !$this->inlinePrimaryKey($blueprint)
        ) {
            $definitions[] = 'PRIMARY KEY ('
                . $this->quoteColumns($primary)
                . ')';
        }

        foreach ($blueprint->foreignKeys() as $foreign) {
            $definitions[] = $this->compileForeign(
                $foreign
            );
        }

        $indexes = $blueprint->indexes();

        foreach ($indexes as $index) {
            $definition = $this->inlineIndex(
                $index
            );

            if ($definition !== null) {
                $definitions[] = $definition;
            }
        }

        $statements = [
            'CREATE TABLE '
            . $this->quote($blueprint->table)
            . ' ('
            . implode(', ', $definitions)
            . ')'
            . $this->tableSuffix(),
        ];

        foreach ($indexes as $index) {
            if ($this->inlineIndex($index) === null) {
                $statements[] = $this->compileIndex(
                    $blueprint->table,
                    $index
                );
            }
        }

        return $statements;
    }

    protected function compileColumn(
        ColumnDefinition $column
    ): string {
        if ($column->isAutoIncrement()) {
            return $this->autoIncrementColumn(
                $column
            );
        }

        $sql = $this->quote($column->name)
            . ' '
            . $this->columnType($column)
            . $this->unsignedModifier($column)
            . (
                $column->isNullable()
                    ? ' NULL'
                    : ' NOT NULL'
            );

        if ($column->hasDefault()) {
            $sql .= ' DEFAULT '
                . $this->compileDefault($column);
        }

        return $sql . $this->columnChecks($column);
    }

    protected function unsignedModifier(
        ColumnDefinition $column
    ): string {
        return '';
    }

    protected function columnChecks(
        ColumnDefinition $column
    ): string {
        return '';
    }

    protected function tableSuffix(): string
    {
        return '';
    }

    protected function compileDefault(
        ColumnDefinition $column
    ): string {
        if ($column->usesCurrentTimestamp()) {
            return 'CURRENT_TIMESTAMP';
        }

        $value = $column->defaultValue();

        if ($value === null) {
            return 'NULL';
        }

        if (
            in_array(
                $column->type,
                [ColumnType::Text, ColumnType::Binary],
                true
            )
        ) {
            throw new SchemaException(
                'Non-NULL text and binary defaults are not portable.'
            );
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR
                | JSON_PRESERVE_ZERO_FRACTION
            );
        }

        if (
            str_contains($value, '\\')
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $value
            ) !== 0
        ) {
            throw new SchemaException(
                'Unsupported characters in schema default.'
            );
        }

        return "'"
            . str_replace("'", "''", $value)
            . "'";
    }

    protected function inlineIndex(
        IndexDefinition $index
    ): ?string {
        return null;
    }

    protected function compileIndex(
        string $table,
        IndexDefinition $index
    ): string {
        return 'CREATE '
            . ($index->unique ? 'UNIQUE ' : '')
            . 'INDEX '
            . $this->quote($index->name)
            . ' ON '
            . $this->quote($table)
            . ' ('
            . $this->quoteColumns($index->columns)
            . ')';
    }

    protected function compileForeign(
        ForeignKeyDefinition $foreign
    ): string {
        return 'CONSTRAINT '
            . $this->quote($foreign->name)
            . ' FOREIGN KEY ('
            . $this->quoteColumns($foreign->columns)
            . ') REFERENCES '
            . $this->quote(
                $foreign->referencedTable()
            )
            . ' ('
            . $this->quoteColumns(
                $foreign->referencedColumns()
            )
            . ') ON DELETE '
            . $foreign->deleteAction()
            . ' ON UPDATE '
            . $foreign->updateAction();
    }

    public function compileDrop(
        string $table,
        bool $ifExists = false
    ): string {
        return 'DROP TABLE '
            . ($ifExists ? 'IF EXISTS ' : '')
            . $this->quote($table);
    }

    public function compileRename(
        string $from,
        string $to
    ): string {
        return 'ALTER TABLE '
            . $this->quote($from)
            . ' RENAME TO '
            . $this->quote($to);
    }

    /**
     * @param list<string> $columns
     */
    protected function quoteColumns(
        array $columns
    ): string {
        return implode(
            ', ',
            array_map(
                $this->quote(...),
                $columns
            )
        );
    }
}
