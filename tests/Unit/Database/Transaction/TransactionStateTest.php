<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Transaction;

use Careminate\Database\Transaction\Exception\TransactionException;
use Careminate\Database\Transaction\TransactionState;
use PHPUnit\Framework\TestCase;

final class TransactionStateTest extends TestCase
{
    public function testStartsInactive(): void
    {
        $state = new TransactionState();

        self::assertSame(0, $state->level());
        self::assertFalse($state->isActive());
        self::assertFalse($state->isFailed());
    }

    public function testIncrementsTransactionLevel(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->enter();

        self::assertSame(2, $state->level());
        self::assertTrue($state->isActive());
    }

    public function testDecrementsTransactionLevel(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->leave();

        self::assertSame(0, $state->level());
        self::assertFalse($state->isActive());
    }

    public function testRejectsLeavingInactiveState(): void
    {
        $this->expectException(
            TransactionException::class
        );

        new TransactionState()->leave();
    }

    public function testProtectsCallbackBoundary(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->protectCallback();

        $this->expectException(
            TransactionException::class
        );

        $state->assertBoundaryCanClose();
    }

    public function testAllowsClosingNestedLevel(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->protectCallback();
        $state->enter();

        $state->assertBoundaryCanClose();

        self::assertSame(2, $state->level());
    }

    public function testReleasesCallbackProtection(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->protectCallback();
        $state->releaseCallback();

        $state->assertBoundaryCanClose();

        self::assertFalse($state->hasCallbacks());
    }

    public function testRejectsFailedState(): void
    {
        $state = new TransactionState();

        $state->markFailed();

        $this->expectException(
            TransactionException::class
        );

        $state->enter();
    }

    public function testResetsFailedState(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->markFailed();
        $state->reset();

        self::assertSame(0, $state->level());
        self::assertFalse($state->isFailed());
    }

    public function testRejectsResetDuringCallback(): void
    {
        $state = new TransactionState();

        $state->enter();
        $state->protectCallback();

        $this->expectException(
            TransactionException::class
        );

        $state->reset();
    }

    public function testRejectsProtectingInactiveTransaction(): void
    {
        $this->expectException(
            TransactionException::class
        );

        new TransactionState()->protectCallback();
    }

    public function testRejectsMissingCallbackBoundary(): void
    {
        $this->expectException(
            TransactionException::class
        );

        new TransactionState()->releaseCallback();
    }
}
