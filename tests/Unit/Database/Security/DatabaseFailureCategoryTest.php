<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Security;

use Careminate\Database\Security\DatabaseFailureCategory;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseFailureCategoryTest extends TestCase
{
    public function testConstraintFailureDoesNotReturnDriverMessage(): void
    {
        $error = new PDOException('Private SQL and password', 23000);
        self::assertSame(
            DatabaseFailureCategory::Constraint,
            DatabaseFailureCategory::classify($error),
        );
    }

    public function testWrappedNonSqlstateIsClassifiedAsOther(): void
    {
        $error = new RuntimeException('Private DSN', 0, new PDOException('Private credential', 8001));
        // Numeric 8001 is not a five-character SQLSTATE; fail closed.
        self::assertSame(DatabaseFailureCategory::Other, DatabaseFailureCategory::classify($error));
    }

    public function testWrappedTransactionFailure(): void
    {
        $error = new RuntimeException('Private SQL', 0, new PDOException('Driver details', 40001));
        self::assertSame(DatabaseFailureCategory::Transaction, DatabaseFailureCategory::classify($error));
    }

    public function testUnknownFailureHasFixedCategory(): void
    {
        self::assertSame(DatabaseFailureCategory::Unknown, DatabaseFailureCategory::classify(new RuntimeException('secret')));
    }
}
