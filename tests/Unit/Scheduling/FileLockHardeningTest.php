<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Scheduling;

use Careminate\Scheduling\Exception\SchedulingException;
use Careminate\Scheduling\Lock\FileLock;
use Careminate\Scheduling\TaskStatus;
use PHPUnit\Framework\TestCase;

final class FileLockHardeningTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/caremi-lock-' . bin2hex(random_bytes(12));
        if (!mkdir($this->directory, 0700)) {
            throw new \RuntimeException('Test lock directory could not be created.');
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $path) {
            if (is_dir($path) && !is_link($path)) {
                rmdir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($this->directory);
    }

    public function testRejectsInvalidClaim(): void
    {
        $this->expectException(SchedulingException::class);
        new FileLock($this->directory)->execute('invalid/name', 1, static function (): void {
        });
    }

    public function testRejectsNegativeMinute(): void
    {
        $this->expectException(SchedulingException::class);
        new FileLock($this->directory)->execute('example', -1, static function (): void {
        });
    }

    public function testClaimPersistsAcrossInstances(): void
    {
        $first = new FileLock($this->directory);
        $second = new FileLock($this->directory);
        $runs = 0;
        $task = static function () use (&$runs): void {
            $runs++;
        };
        self::assertSame(TaskStatus::Completed, $first->execute('example', 100, $task));
        self::assertSame(TaskStatus::Skipped, $second->execute('example', 100, $task));
        self::assertSame(TaskStatus::Skipped, $second->execute('example', 99, $task));
        self::assertSame(TaskStatus::Completed, $second->execute('example', 101, $task));
        self::assertSame(2, $runs);
    }

    public function testFailedTaskDoesNotRepeatInSameMinute(): void
    {
        $lock = new FileLock($this->directory);
        try {
            $lock->execute('example', 100, static function (): void {
                throw new \RuntimeException('diagnostic');
            });
            self::fail('Expected task failure.');
        } catch (\RuntimeException $exception) {
            self::assertSame('diagnostic', $exception->getMessage());
        }
        self::assertSame(TaskStatus::Skipped, $lock->execute('example', 100, static function (): void {
        }));
    }

    public function testRejectsCorruptLockFile(): void
    {
        file_put_contents($this->directory . '/' . hash('sha256', 'example') . '.lock', 'invalid');
        $this->expectException(SchedulingException::class);
        new FileLock($this->directory)->execute('example', 100, static function (): void {
        });
    }

    public function testRejectsDirectoryInPlaceOfLockFile(): void
    {
        mkdir($this->directory . '/' . hash('sha256', 'example') . '.lock');
        $this->expectException(SchedulingException::class);
        new FileLock($this->directory)->execute('example', 100, static function (): void {
        });
    }

    public function testRejectsSymlinkWhereSupported(): void
    {
        $target = $this->directory . '/target';
        file_put_contents($target, '');
        if (!@symlink($target, $this->directory . '/' . hash('sha256', 'example') . '.lock')) {
            self::markTestSkipped('Symbolic links are unavailable.');
        }
        $this->expectException(SchedulingException::class);
        new FileLock($this->directory)->execute('example', 100, static function (): void {
        });
    }
}
