<?php

declare(strict_types=1);

namespace Careminate\Database\Transaction;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Transaction\Contract\TransactionManagerInterface;
use Careminate\Database\Transaction\Exception\TransactionException;
use Closure;
use Throwable;

final class TransactionManager implements TransactionManagerInterface
{
    private readonly TransactionState $state;

    public function __construct(
        private readonly ConnectionInterface $database
    ) {
        $this->state = new TransactionState();
    }

    public function level(): int
    {
        return $this->state->level();
    }

    public function isActive(): bool
    {
        return $this->state->isActive();
    }

    public function isFailed(): bool
    {
        return $this->state->isFailed();
    }

    public function begin(): void
    {
        $this->state->assertHealthy();

        $pdo = $this->database->pdo();

        $level = $this->state->level();

        if ($level === 0 && $pdo->inTransaction()) {
            throw new TransactionException(
                'An unmanaged PDO transaction is already active.'
            );
        }

        if ($level > 0) {
            $this->assertSynchronized();
        }

        try {
            if ($level === 0) {
                $pdo->beginTransaction();
            } else {
                $savepoint = new Savepoint($level + 1);

                $this->database->execute(
                    $savepoint->createSql()
                );
            }

            $this->state->enter();

            $this->assertSynchronized();
        } catch (Throwable $exception) {
            $this->state->markFailed();

            throw new TransactionException(
                'Unable to begin database transaction.',
                0,
                $exception
            );
        }
    }

    public function commit(): void
    {
        $this->state->assertBoundaryCanClose();

        $this->close(true);
    }

    public function rollBack(): void
    {
        $this->state->assertBoundaryCanClose();

        $this->close(false);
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
        $initialLevel = $this->state->level();

        $this->begin();

        $expectedLevel = $initialLevel + 1;

        $this->state->protectCallback();

        try {
            try {
                $result = $callback($this->database);

                $this->assertSynchronized();

                if ($this->state->level() !== $expectedLevel) {
                    throw new TransactionException(
                        'Callback left unbalanced transaction levels.'
                    );
                }
            } finally {
                $this->state->releaseCallback();
            }

            $this->close(true);

            return $result;
        } catch (Throwable $exception) {
            try {
                $this->rollbackToLevel($initialLevel);
            } catch (Throwable $rollbackFailure) {
                $this->state->markFailed();

                throw new TransactionException(
                    'Transaction cleanup failed. '
                    . 'Database state requires inspection.',
                    0,
                    $rollbackFailure
                );
            }

            throw $exception;
        }
    }

    public function recover(): void
    {
        if ($this->state->hasCallbacks()) {
            throw new TransactionException(
                'Cannot recover during a transaction callback.'
            );
        }

        if (!$this->state->isFailed()) {
            throw new TransactionException(
                'Recovery requires a failed transaction state.'
            );
        }

        $pdo = $this->database->pdo();

        try {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $this->state->reset();
        } catch (Throwable $exception) {
            $this->state->markFailed();

            throw new TransactionException(
                'Unable to recover database transaction state.',
                0,
                $exception
            );
        }
    }

    private function close(
        bool $commit
    ): void {
        $this->state->assertHealthy();

        $level = $this->state->level();

        if ($level === 0) {
            throw new TransactionException(
                'No active managed transaction.'
            );
        }

        $this->assertSynchronized();

        $pdo = $this->database->pdo();

        try {
            if ($level === 1) {
                if ($commit) {
                    $pdo->commit();
                } else {
                    $pdo->rollBack();
                }
            } else {
                $savepoint = new Savepoint($level);

                if (!$commit) {
                    $this->database->execute(
                        $savepoint->rollbackSql()
                    );
                }

                $this->database->execute(
                    $savepoint->releaseSql()
                );
            }

            $this->state->leave();

            $this->assertSynchronized();
        } catch (Throwable $exception) {
            $this->state->markFailed();

            throw new TransactionException(
                $commit
                    ? 'Database transaction commit failed.'
                    : 'Database transaction rollback failed.',
                0,
                $exception
            );
        }
    }

    private function rollbackToLevel(
        int $target
    ): void {
        $this->state->assertHealthy();

        $this->assertSynchronized();

        if ($this->state->level() < $target) {
            $this->state->markFailed();

            throw new TransactionException(
                'Transaction depth changed unexpectedly.'
            );
        }

        while ($this->state->level() > $target) {
            $this->close(false);
        }
    }

    private function assertSynchronized(): void
    {
        $this->state->assertHealthy();

        $pdo = $this->database->pdo();

        if (
            $this->state->isActive()
            !== $pdo->inTransaction()
        ) {
            $this->state->markFailed();

            throw new TransactionException(
                'Managed transaction state does not match PDO. '
                . 'An implicit commit or external transaction '
                . 'operation may have occurred.'
            );
        }
    }
}
