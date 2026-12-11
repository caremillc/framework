<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Schema\Exception\SchemaException;

final class Blueprint
{
    /**
     * @var array<string, ColumnDefinition>
     */
    private array $columns = [];

    /**
     * @var list<IndexDefinition>
     */
    private array $indexes = [];

    /**
     * @var list<ForeignKeyDefinition>
     */
    private array $foreignKeys = [];

    /**
     * @var list<string>
     */
    private array $primary = [];

    public function __construct(
        public readonly string $table
    ) {
        Identifier::validate($table);
    }

    public function id(
        string $name = 'id'
    ): ColumnDefinition {
        return $this->bigInteger($name)
            ->unsigned()
            ->autoIncrement();
    }

    public function integer(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Integer
            )
        );
    }

    public function bigInteger(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::BigInteger
            )
        );
    }

    public function foreignId(
        string $name
    ): ColumnDefinition {
        return $this->bigInteger($name)
            ->unsigned();
    }

    public function string(
        string $name,
        int $length = 255
    ): ColumnDefinition {
        if ($length < 1 || $length > 16383) {
            throw new SchemaException(
                'Invalid string column length.'
            );
        }

        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::String,
                length: $length
            )
        );
    }

    public function text(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Text
            )
        );
    }

    public function boolean(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Boolean
            )
        );
    }

    public function decimal(
        string $name,
        int $precision = 10,
        int $scale = 2
    ): ColumnDefinition {
        if (
            $precision < 1
            || $precision > 65
            || $scale < 0
            || $scale > 30
            || $scale > $precision
        ) {
            throw new SchemaException(
                'Invalid decimal precision or scale.'
            );
        }

        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Decimal,
                precision: $precision,
                scale: $scale
            )
        );
    }

    public function date(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Date
            )
        );
    }

    public function dateTime(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::DateTime
            )
        );
    }

    public function timestamp(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Timestamp
            )
        );
    }

    public function binary(
        string $name
    ): ColumnDefinition {
        return $this->add(
            new ColumnDefinition(
                $name,
                ColumnType::Binary
            )
        );
    }

    public function timestamps(): void
    {
        $this->timestamp('created_at')
            ->useCurrent();

        $this->timestamp('updated_at')
            ->useCurrent();
    }

    /**
     * @param string|non-empty-list<string> $columns
     */
    public function primary(
        string|array $columns
    ): void {
        if ($this->primary !== []) {
            throw new SchemaException(
                'Primary key is already defined.'
            );
        }

        $this->primary =
            $this->normalizeColumns($columns);
    }

    /**
     * @param string|non-empty-list<string> $columns
     */
    public function index(
        string|array $columns,
        ?string $name = null
    ): IndexDefinition {
        return $this->addIndex(
            $columns,
            $name,
            false
        );
    }

    /**
     * @param string|non-empty-list<string> $columns
     */
    public function unique(
        string|array $columns,
        ?string $name = null
    ): IndexDefinition {
        return $this->addIndex(
            $columns,
            $name,
            true
        );
    }

    /**
     * @param string|non-empty-list<string> $columns
     */
    public function foreign(
        string|array $columns,
        ?string $name = null
    ): ForeignKeyDefinition {
        $columns = $this->normalizeColumns(
            $columns
        );

        $definition = new ForeignKeyDefinition(
            $name ?? Identifier::generated(
                $this->table,
                $columns,
                'foreign'
            ),
            $columns
        );

        $this->foreignKeys[] = $definition;

        return $definition;
    }

    /**
     * @return list<ColumnDefinition>
     */
    public function columns(): array
    {
        return array_values($this->columns);
    }

    /**
     * @return list<string>
     */
    public function primaryColumns(): array
    {
        $primary = $this->primary;

        foreach ($this->columns as $column) {
            if ($column->isPrimary()) {
                $primary[] = $column->name;
            }
        }

        return $primary;
    }

    /**
     * @return list<IndexDefinition>
     */
    public function indexes(): array
    {
        $indexes = $this->indexes;

        foreach ($this->columns as $column) {
            if (!$column->isUnique()) {
                continue;
            }

            $columns = [$column->name];

            $indexes[] = new IndexDefinition(
                Identifier::generated(
                    $this->table,
                    $columns,
                    'unique'
                ),
                $columns,
                true
            );
        }

        return $indexes;
    }

    /**
     * @return list<ForeignKeyDefinition>
     */
    public function foreignKeys(): array
    {
        return $this->foreignKeys;
    }

    public function validate(): void
    {
        if ($this->columns === []) {
            throw new SchemaException(
                'A table must contain at least one column.'
            );
        }

        $primary = $this->primaryColumns();

        if (
            count(array_unique($primary))
            !== count($primary)
        ) {
            throw new SchemaException(
                'Duplicate primary key column.'
            );
        }

        $this->assertColumnsExist($primary);

        $autoIncrement = [];

        foreach ($this->columns as $column) {
            if (
                in_array(
                    $column->name,
                    $primary,
                    true
                )
                && $column->isNullable()
            ) {
                throw new SchemaException(
                    'Primary key columns cannot be nullable.'
                );
            }

            if (
                $column->hasDefault()
                && !$column->usesCurrentTimestamp()
                && $column->defaultValue() === null
                && !$column->isNullable()
            ) {
                throw new SchemaException(
                    'NULL default requires a nullable column.'
                );
            }

            if (
                $column->type === ColumnType::String
                && (
                    $column->length === null
                    || $column->length < 1
                    || $column->length > 16383
                )
            ) {
                throw new SchemaException(
                    'Invalid string column definition.'
                );
            }

            if (
                $column->type === ColumnType::Decimal
                && (
                    $column->precision === null
                    || $column->scale === null
                    || $column->precision < 1
                    || $column->precision > 65
                    || $column->scale < 0
                    || $column->scale > 30
                    || $column->scale > $column->precision
                )
            ) {
                throw new SchemaException(
                    'Invalid decimal column definition.'
                );
            }

            if ($column->isAutoIncrement()) {
                $autoIncrement[] = $column->name;

                if ($column->hasDefault()) {
                    throw new SchemaException(
                        'Auto increment cannot have a default.'
                    );
                }
            }
        }

        if (
            $autoIncrement !== []
            && (
                count($autoIncrement) !== 1
                || $primary !== $autoIncrement
            )
        ) {
            throw new SchemaException(
                'Auto increment requires a single-column primary key.'
            );
        }

        $names = [];

        foreach ($this->indexes() as $index) {
            $this->assertColumnsExist(
                $index->columns
            );

            $key = strtolower($index->name);

            if (isset($names[$key])) {
                throw new SchemaException(
                    'Duplicate schema constraint name.'
                );
            }

            $names[$key] = true;
        }

        foreach ($this->foreignKeys as $foreign) {
            $this->assertColumnsExist(
                $foreign->columns
            );

            $foreign->referencedTable();

            $references =
                $foreign->referencedColumns();

            if (
                count($foreign->columns)
                !== count($references)
            ) {
                throw new SchemaException(
                    'Foreign key column counts do not match.'
                );
            }

            if (
                count(array_unique(array_map(
                    strtolower(...),
                    $references
                ))) !== count($references)
            ) {
                throw new SchemaException(
                    'Duplicate referenced foreign key column.'
                );
            }

            if (
                $foreign->deleteAction() === 'SET NULL'
                || $foreign->updateAction() === 'SET NULL'
            ) {
                foreach ($foreign->columns as $column) {
                    if (
                        !$this->columns[
                            strtolower($column)
                        ]->isNullable()
                    ) {
                        throw new SchemaException(
                            'SET NULL requires nullable columns.'
                        );
                    }
                }
            }

            $key = strtolower($foreign->name);

            if (isset($names[$key])) {
                throw new SchemaException(
                    'Duplicate schema constraint name.'
                );
            }

            $names[$key] = true;
        }
    }

    private function add(
        ColumnDefinition $column
    ): ColumnDefinition {
        $key = strtolower($column->name);

        if (isset($this->columns[$key])) {
            throw new SchemaException(
                'Duplicate schema column.'
            );
        }

        $this->columns[$key] = $column;

        return $column;
    }

    /**
     * @param string|non-empty-list<string> $columns
     */
    private function addIndex(
        string|array $columns,
        ?string $name,
        bool $unique
    ): IndexDefinition {
        $columns = $this->normalizeColumns(
            $columns
        );

        $definition = new IndexDefinition(
            $name ?? Identifier::generated(
                $this->table,
                $columns,
                $unique ? 'unique' : 'index'
            ),
            $columns,
            $unique
        );

        $this->indexes[] = $definition;

        return $definition;
    }

    /**
     * @param string|non-empty-list<string> $columns
     *
     * @return non-empty-list<string>
     */
    private function normalizeColumns(
        string|array $columns
    ): array {
        $columns = is_string($columns)
            ? [$columns]
            : $columns;

        foreach ($columns as $column) {
            Identifier::validate($column);
        }

        if (
            count(array_unique(array_map(
                strtolower(...),
                $columns
            ))) !== count($columns)
        ) {
            throw new SchemaException(
                'Duplicate constraint column.'
            );
        }

        return $columns;
    }

    /**
     * @param list<string> $columns
     */
    private function assertColumnsExist(
        array $columns
    ): void {
        foreach ($columns as $column) {
            $definition = $this->columns[
                strtolower($column)
            ] ?? null;

            if (
                $definition === null
                || $definition->name !== $column
            ) {
                throw new SchemaException(
                    'Constraint references an undefined column.'
                );
            }
        }
    }
}
