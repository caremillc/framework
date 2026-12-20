<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Security;

use PDO;
use PHPUnit\Framework\TestCase;

/** Reference raw PDO usage, not a test of the Careminate driver internals. */
final class NativePreparedReadTest extends TestCase
{
    public function testFixedSqlTemplateTreatsInputAsData(): void
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE example (name TEXT NOT NULL)');
        $insert = $pdo->prepare('INSERT INTO example (name) VALUES (:name)');
        if ($insert === false) {
            self::fail('Unable to prepare fixture insert.');
        }
        $insert->bindValue(':name', "O'Reilly", PDO::PARAM_STR);
        $insert->execute();

        $read = $pdo->prepare('SELECT COUNT(*) FROM example WHERE name = :name');
        if ($read === false) {
            self::fail('Unable to prepare diagnostic query.');
        }
        $read->bindValue(':name', "' OR '1'='1", PDO::PARAM_STR);
        $read->execute();
        self::assertSame(0, (int) $read->fetchColumn());
        $read->bindValue(':name', "O'Reilly", PDO::PARAM_STR);
        $read->execute();
        self::assertSame(1, (int) $read->fetchColumn());
    }
}
