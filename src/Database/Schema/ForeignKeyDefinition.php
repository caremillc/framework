<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Schema\Exception\SchemaException;

final class ForeignKeyDefinition
{
    /**
     * @var list<string>
     */
    private array $references = [];

    private ?string $table = null;

    private string $deleteAction = 'RESTRICT';

    private string $updateAction = 'RESTRICT';

    /**
     * @param non-empty-list<string> $columns
     */
    public function __construct(
        public readonly string $name,
        public readonly array $columns
    ) {
        Identifier::validate($name);

        foreach ($columns as $column) {
            Identifier::validate($column);
        }
    }

    public function references(
        string ...$columns
    ): self {
        if ($columns === []) {
            throw new SchemaException(
                'Referenced columns are required.'
            );
        }

        foreach ($columns as $column) {
            Identifier::validate($column);
        }

        $this->references = array_values($columns);

        return $this;
    }

    public function on(
        string $table
    ): self {
        $this->table = Identifier::validate($table);

        return $this;
    }

    public function onDelete(
        string $action
    ): self {
        $this->deleteAction =
            $this->validateAction($action);

        return $this;
    }

    public function onUpdate(
        string $action
    ): self {
        $this->updateAction =
            $this->validateAction($action);

        return $this;
    }

    public function cascadeOnDelete(): self
    {
        return $this->onDelete('CASCADE');
    }

    public function cascadeOnUpdate(): self
    {
        return $this->onUpdate('CASCADE');
    }

    public function nullOnDelete(): self
    {
        return $this->onDelete('SET NULL');
    }

    public function nullOnUpdate(): self
    {
        return $this->onUpdate('SET NULL');
    }

    /**
     * @return list<string>
     */
    public function referencedColumns(): array
    {
        return $this->references;
    }

    public function referencedTable(): string
    {
        return $this->table
            ?? throw new SchemaException(
                'Referenced table is required.'
            );
    }

    public function deleteAction(): string
    {
        return $this->deleteAction;
    }

    public function updateAction(): string
    {
        return $this->updateAction;
    }

    private function validateAction(
        string $action
    ): string {
        $action = strtoupper(trim($action));

        if (
            !in_array(
                $action,
                [
                    'RESTRICT',
                    'CASCADE',
                    'SET NULL',
                    'NO ACTION',
                ],
                true
            )
        ) {
            throw new SchemaException(
                'Unsupported foreign key action.'
            );
        }

        return $action;
    }

}
