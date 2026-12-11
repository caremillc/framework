<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Transaction;

use Careminate\Database\Transaction\Exception\TransactionException;
use Careminate\Database\Transaction\Savepoint;
use PHPUnit\Framework\TestCase;

final class SavepointTest extends TestCase
{
    public function testGeneratesSavepointName(): void
    {
        $savepoint = new Savepoint(2);

        self::assertSame(
            'careminate_sp_2',
            $savepoint->name
        );
    }

    public function testCompilesCreateStatement(): void
    {
        self::assertSame(
            'SAVEPOINT careminate_sp_2',
            new Savepoint(2)->createSql()
        );
    }

    public function testCompilesReleaseStatement(): void
    {
        self::assertSame(
            'RELEASE SAVEPOINT careminate_sp_3',
            new Savepoint(3)->releaseSql()
        );
    }

    public function testCompilesRollbackStatement(): void
    {
        self::assertSame(
            'ROLLBACK TO SAVEPOINT careminate_sp_4',
            new Savepoint(4)->rollbackSql()
        );
    }

    public function testRejectsOutermostSavepoint(): void
    {
        $this->expectException(
            TransactionException::class
        );

        new Savepoint(1);
    }

    public function testRejectsNegativeLevel(): void
    {
        $this->expectException(
            TransactionException::class
        );

        new Savepoint(-1);
    }
}
