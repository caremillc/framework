<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Scheduling;

use Careminate\Scheduling\Contract\ScheduledTaskInterface;
use Careminate\Scheduling\Exception\SchedulingException;
use Careminate\Scheduling\{Frequency, Schedule, ScheduledTask, Scheduler, TaskStatus};
use Careminate\Scheduling\Lock\FileLock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class SchedulerTest extends TestCase
{
    public function testTimezone(): void
    {
        $frequency = Frequency::dailyAt(9, 0, 'Asia/Dubai');
        self::assertTrue($frequency->isDue(new DateTimeImmutable('2026-12-14T05:00:00Z')));
        self::assertFalse($frequency->isDue(new DateTimeImmutable('2026-12-14T05:01:00Z')));
    }
    public function testDuplicateRegistration(): void
    {
        $schedule = new Schedule();
        $task = new ScheduledTask('test', Frequency::everyMinute(), static function (): void {
        });
        $schedule->add($task);
        $this->expectException(SchedulingException::class);
        $schedule->add($task);
    }
    public function testClaimAndFailureIsolation(): void
    {
        $directory = sys_get_temp_dir() . '/schedule-' . bin2hex(random_bytes(8));
        mkdir($directory);
        try {
            $schedule = new Schedule();
            $schedule->add(new ScheduledTask('failure', Frequency::everyMinute(), static function (): void {
                throw new \RuntimeException();
            }));
            $schedule->add(new ScheduledTask('success', Frequency::everyMinute(), static function (): void {
            }));
            $scheduler = new Scheduler($schedule, new FileLock($directory), static function (string $class): ScheduledTaskInterface {
                throw new \LogicException();
            });
            $now = new DateTimeImmutable('2026-12-14T05:00:00Z');
            self::assertSame([TaskStatus::Failed, TaskStatus::Completed], array_column($scheduler->run($now), 'status'));
            self::assertSame([TaskStatus::Skipped, TaskStatus::Skipped], array_column($scheduler->run($now), 'status'));
            self::assertSame([TaskStatus::Failed, TaskStatus::Completed], array_column($scheduler->run($now->modify('+1 minute')), 'status'));
        } finally {
            foreach (glob($directory . '/*.lock') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
