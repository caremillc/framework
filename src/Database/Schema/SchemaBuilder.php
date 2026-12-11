<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Schema\Contract\SchemaBuilderInterface;
use Careminate\Database\Schema\Contract\SchemaGrammarInterface;
use Careminate\Database\Schema\Exception\SchemaException;
use Closure;
use Throwable;

final class SchemaBuilder implements SchemaBuilderInterface
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SchemaGrammarInterface $grammar
    ) {
    }

    /**
     * @param Closure(Blueprint): void $definition
     */
    public function create(
        string $table,
        Closure $definition
    ): void {
        $statements = $this->compileCreate(
            $table,
            $definition
        );

        $this->executeStatements($statements);
    }

    /**
     * @param Closure(Blueprint): void $definition
     *
     * @return non-empty-list<string>
     */
    public function compileCreate(
        string $table,
        Closure $definition
    ): array {
        $blueprint = new Blueprint($table);

        $definition($blueprint);

        return $this->grammar->compileCreate(
            $blueprint
        );
    }

    public function hasTable(
        string $table
    ): bool {
        $query = $this->grammar->compileHasTable(
            $table
        );

        $result = $this->database->scalar(
            $query->sql,
            $query->bindings
        );

        return $result === 1 || $result === '1';
    }

    public function hasColumn(
        string $table,
        string $column
    ): bool {
        Identifier::validate($column);

        return in_array(
            $column,
            $this->columns($table),
            true
        );
    }

    /**
     * @return list<string>
     */
    public function columns(
        string $table
    ): array {
        $query = $this->grammar->compileColumns(
            $table
        );

        $rows = $this->database->select(
            $query->sql,
            $query->bindings
        );

        $columns = [];

        foreach ($rows as $row) {
            $name = $row['name'] ?? null;

            if (!is_string($name)) {
                throw new SchemaException(
                    'Invalid database column metadata.'
                );
            }

            $columns[] = $name;
        }

        return $columns;
    }

    public function drop(string $table): void
    {
        $sql = $this->grammar->compileDrop($table);

        $this->assertDdlAllowed();

        $this->database->execute($sql);
    }

    private function assertDdlAllowed(): void
    {
        if ($this->database->transactions()->isFailed()) {
            throw new SchemaException(
                'Cannot modify schema while transaction state is failed.'
            );
        }

        if (
            $this->database->driver() === 'mysql'
            && $this->database->inTransaction()
        ) {
            throw new SchemaException(
                'MySQL schema operations cannot run '
                    . 'inside an existing transaction.'
            );
        }
    }

    public function dropIfExists(string $table): void
    {
        $sql = $this->grammar->compileDrop(
            $table,
            true
        );

        $this->assertDdlAllowed();

        $this->database->execute($sql);
    }

    public function rename(
        string $from,
        string $to
    ): void {
        $sql = $this->grammar->compileRename(
            $from,
            $to
        );

        $this->assertDdlAllowed();

        $this->database->execute($sql);
    }

    /**
     * @param non-empty-list<string> $statements
     */
    private function executeStatements(
        array $statements
    ): void {
        $this->assertDdlAllowed();

        $database = $this->database;

        try {
            if ($database->driver() === 'sqlite') {
                if (
                    $database->inTransaction()
                    && $database->transactionLevel() === 0
                ) {
                    // Preserve compatibility with caller-owned
                    // unmanaged PDO transactions.

                    foreach ($statements as $statement) {
                        $database->execute($statement);
                    }

                    return;
                }

                $database->transaction(
                    static function (
                        ConnectionInterface $connection
                    ) use ($statements): void {
                        foreach ($statements as $statement) {
                            $connection->execute($statement);
                        }
                    }
                );

                return;
            }

            foreach ($statements as $statement) {
                $database->execute($statement);
            }
        } catch (Throwable $exception) {
            throw new SchemaException(
                'Schema creation failed.',
                0,
                $exception
            );
        }
    }
}
