<?php

declare(strict_types=1);

namespace Careminate\Database;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectorInterface;
use Careminate\Database\Exception\ConnectionException;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\Query\Builder;
use Careminate\Database\Query\Contract\BuilderInterface;
use Careminate\Database\Query\GrammarFactory;
use Careminate\Database\Schema\Contract\SchemaBuilderInterface;
use Careminate\Database\Schema\SchemaBuilder;
use Careminate\Database\Schema\SchemaGrammarFactory;
use Careminate\Database\Transaction\Contract\TransactionManagerInterface;
use Careminate\Database\Transaction\Exception\TransactionException;
use Careminate\Database\Transaction\TransactionManager;
use Closure;
use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use SensitiveParameter;

final class Connection implements ConnectionInterface
{
    private ?PDO $connection = null;

    private ?TransactionManager $transactionManager = null;
    /**
     * @param array<array-key, mixed> $configuration
     */
    public function __construct(
        private readonly string $name,
        private readonly string $driver,
        private readonly ConnectorInterface $connector,
        #[SensitiveParameter]
        private readonly array $configuration
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function pdo(): PDO
    {
        return $this->connection
            ??= $this->connector->connect(
                $this->configuration
            );
    }

    public function isConnected(): bool
    {
        return $this->connection !== null;
    }

    public function disconnect(): void
    {
        if (
            $this->transactionManager !== null
            && (
                $this->transactionManager->isActive()
                || $this->transactionManager->isFailed()
            )
        ) {
            throw new TransactionException(
                'Cannot disconnect while a managed transaction '
                    . 'is active or requires recovery.'
            );
        }

        if ($this->connection?->inTransaction() === true) {
            throw new ConnectionException(
                'Cannot disconnect during an active PDO transaction.'
            );
        }

        $this->connection = null;
    }


    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     * @return list<array<string, mixed>>
     */
    public function select(
        string $sql,
        array $bindings = []
    ): array {
        $statement = $this->statement(
            $sql,
            $bindings
        );

        try {
            /** @var list<array<string, mixed>> $rows */
            $rows = $statement->fetchAll(
                PDO::FETCH_ASSOC
            );

            return $rows;
        } catch (PDOException $exception) {
            throw new QueryException(
                'Unable to fetch database records.',
                0,
                $exception
            );
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     * @return array<string, mixed>|null
     */
    public function selectOne(
        string $sql,
        array $bindings = []
    ): ?array {
        $statement = $this->statement(
            $sql,
            $bindings
        );

        try {
            /** @var array<string, mixed>|false $row */
            $row = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            return $row === false
                ? null
                : $row;
        } catch (PDOException $exception) {
            throw new QueryException(
                'Unable to fetch database record.',
                0,
                $exception
            );
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     */
    public function scalar(
        string $sql,
        array $bindings = []
    ): mixed {
        $statement = $this->statement(
            $sql,
            $bindings
        );

        try {
            /** @var list<mixed>|false $row */
            $row = $statement->fetch(
                PDO::FETCH_NUM
            );

            return $row === false
                ? null
                : ($row[0] ?? null);
        } catch (PDOException $exception) {
            throw new QueryException(
                'Unable to fetch scalar database result.',
                0,
                $exception
            );
        } finally {
            $statement->closeCursor();
        }
    }

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     */
    public function execute(
        string $sql,
        array $bindings = []
    ): int {
        $statement = $this->statement(
            $sql,
            $bindings
        );

        try {
            return $statement->rowCount();
        } catch (PDOException $exception) {
            throw new QueryException(
                'Unable to determine affected database rows.',
                0,
                $exception
            );
        } finally {
            $statement->closeCursor();
        }
    }

    public function lastInsertId(): string
    {
        try {
            $identifier = $this->pdo()
                ->lastInsertId();

            if ($identifier === false) {
                throw new QueryException(
                    'Database driver did not provide an inserted identifier.'
                );
            }

            return $identifier;
        } catch (PDOException $exception) {
            throw new QueryException(
                'Unable to retrieve inserted identifier.',
                0,
                $exception
            );
        }
    }

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     */
    private function statement(
        string $sql,
        #[SensitiveParameter]
        array $bindings
    ): PDOStatement {
        if (trim($sql) === '') {
            throw new InvalidArgumentException(
                'Database statement cannot be empty.'
            );
        }

        $parameters = $this->normalizeBindings(
            $bindings
        );

        // Connection errors retain their own exception type.
        $pdo = $this->pdo();

        $statement = null;

        try {
            $prepared = $pdo->prepare($sql);

            if ($prepared === false) {
                throw new QueryException(
                    'Unable to prepare database statement.'
                );
            }

            $statement = $prepared;

            foreach ($parameters as $key => $parameter) {
                if (
                    !$statement->bindValue(
                        $key,
                        $parameter->value,
                        $parameter->type
                    )
                ) {
                    throw new QueryException(
                        'Unable to bind database parameter.'
                    );
                }
            }

            if (!$statement->execute()) {
                throw new QueryException(
                    'Unable to execute database statement.'
                );
            }

            return $statement;
        } catch (PDOException $exception) {
            throw new QueryException(
                'Database statement execution failed.',
                0,
                $exception
            );
        }
    }

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     * @return array<array-key, Parameter>
     */
    private function normalizeBindings(
        array $bindings
    ): array {
        $parameters = [];

        if (array_is_list($bindings)) {
            foreach ($bindings as $index => $value) {
                $parameters[$index + 1] =
                    $value instanceof Parameter
                    ? $value
                    : Parameter::from($value);
            }

            return $parameters;
        }

        foreach ($bindings as $key => $value) {
            if (!is_string($key)) {
                throw new InvalidArgumentException(
                    'Database bindings must use named keys or a positional list.'
                );
            }

            $name = str_starts_with($key, ':')
                ? $key
                : ':' . $key;

            if (
                preg_match(
                    '/^:[a-zA-Z_][a-zA-Z0-9_]*$/D',
                    $name
                ) !== 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid named database parameter.'
                );
            }

            if (isset($parameters[$name])) {
                throw new InvalidArgumentException(
                    'Duplicate named database parameter.'
                );
            }

            $parameters[$name] =
                $value instanceof Parameter
                ? $value
                : Parameter::from($value);
        }

        return $parameters;
    }

    public function table(
        string $table
    ): BuilderInterface {
        return new Builder(
            $this,
            GrammarFactory::create(
                $this->driver()
            ),
            $table
        );
    }

    public function schema(): SchemaBuilderInterface
    {
        return new SchemaBuilder(
            $this,
            SchemaGrammarFactory::create(
                $this->driver()
            )
        );
    }

    public function transactions(): TransactionManagerInterface
    {
        return $this->transactionManager
            ??= new TransactionManager($this);
    }

    public function beginTransaction(): void
    {
        $this->transactions()->begin();
    }

    public function commit(): void
    {
        $this->transactions()->commit();
    }

    public function rollBack(): void
    {
        $this->transactions()->rollBack();
    }

    public function transactionLevel(): int
    {
        return $this->transactionManager?->level() ?? 0;
    }

    public function inTransaction(): bool
    {
        return $this->transactionLevel() > 0
            || ($this->connection?->inTransaction() ?? false);
    }

    /**
     * @template T
     *
     * @param Closure(ConnectionInterface): T $callback
     *
     * @return T
     */
    public function transaction(
        Closure $callback
    ): mixed {
        return $this->transactions()->transaction($callback);
    }
}
