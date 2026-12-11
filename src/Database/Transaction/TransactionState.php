<?php

declare(strict_types=1);

namespace Careminate\Database\Transaction;

use Careminate\Database\Transaction\Exception\TransactionException;

final class TransactionState
{
    private int $level = 0;

    private bool $failed = false;

    /**
     * @var list<int>
     */
    private array $callbackBoundaries = [];

    public function level(): int
    {
        return $this->level;
    }

    public function isActive(): bool
    {
        return $this->level > 0;
    }

    public function isFailed(): bool
    {
        return $this->failed;
    }

    public function enter(): void
    {
        $this->assertHealthy();

        ++$this->level;
    }

    public function leave(): void
    {
        $this->assertHealthy();

        if ($this->level === 0) {
            throw new TransactionException(
                'No active managed transaction.'
            );
        }

        --$this->level;
    }

    public function protectCallback(): void
    {
        $this->assertHealthy();

        if ($this->level === 0) {
            throw new TransactionException(
                'Cannot protect an inactive transaction.'
            );
        }

        $this->callbackBoundaries[] = $this->level;
    }

    public function releaseCallback(): void
    {
        if ($this->callbackBoundaries === []) {
            throw new TransactionException(
                'No protected transaction callback.'
            );
        }

        array_pop($this->callbackBoundaries);
    }

    public function hasCallbacks(): bool
    {
        return $this->callbackBoundaries !== [];
    }

    public function assertBoundaryCanClose(): void
    {
        $boundary = end($this->callbackBoundaries);

        if (
            $boundary !== false
            && $this->level <= $boundary
        ) {
            throw new TransactionException(
                'Cannot manually close a callback-owned transaction.'
            );
        }
    }

    public function markFailed(): void
    {
        $this->failed = true;
    }

    public function assertHealthy(): void
    {
        if ($this->failed) {
            throw new TransactionException(
                'Transaction state is invalid. '
                . 'Recover or disconnect the database connection.'
            );
        }
    }

    public function reset(): void
    {
        if ($this->hasCallbacks()) {
            throw new TransactionException(
                'Cannot reset transaction state during a callback.'
            );
        }

        $this->level = 0;
        $this->failed = false;
    }
}
