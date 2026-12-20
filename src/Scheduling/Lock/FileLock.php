<?php

declare(strict_types=1);

namespace Careminate\Scheduling\Lock;

use Closure;
use Careminate\Scheduling\Contract\LockInterface;
use Careminate\Scheduling\Exception\SchedulingException;
use Careminate\Scheduling\TaskStatus;

final readonly class FileLock implements LockInterface
{
    private string $directory;

    public function __construct(string $directory)
    {
        clearstatcache(true, $directory);
        $real = realpath($directory);
        if ($real === false || is_link($directory) || !is_dir($real) || !is_writable($real)) {
            throw new SchedulingException('Scheduler lock directory is unavailable.');
        }
        $this->directory = $real;
    }

    /** @param Closure(): void $task */
    public function execute(string $name, int $minute, Closure $task): TaskStatus
    {
        if (preg_match('/\A[a-z][a-z0-9_.-]{0,99}\z/', $name) !== 1 || $minute < 0 || $minute > 9999999999999999) {
            throw new SchedulingException('Invalid task claim.');
        }
        clearstatcache(true, $this->directory);
        if (is_link($this->directory) || realpath($this->directory) !== $this->directory || !is_dir($this->directory)) {
            throw new SchedulingException('Scheduler lock directory is unavailable.');
        }
        $path = $this->directory . '/' . hash('sha256', $name) . '.lock';
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new SchedulingException('Invalid lock path.');
        }
        if (file_exists($path)) {
            $stat = @lstat($path);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] > 1) {
                throw new SchedulingException('Invalid lock path.');
            }
        }

        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            throw new SchedulingException('Cannot open task lock.');
        }
        try {
            $stat = fstat($handle);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] > 1) {
                throw new SchedulingException('Invalid lock file.');
            }
            $blocked = 0;
            if (!flock($handle, LOCK_EX | LOCK_NB, $blocked)) {
                if ($blocked === 1) {
                    return TaskStatus::Skipped;
                }
                throw new SchedulingException('Cannot acquire task lock.');
            }
            if (PHP_OS_FAMILY !== 'Windows' && !@chmod($path, 0600)) {
                throw new SchedulingException('Cannot restrict task lock permissions.');
            }
            $stored = stream_get_contents($handle, 64);
            if ($stored === false || ($stored !== '' && preg_match('/\A[0-9]{1,16}\n\z/', $stored) !== 1)) {
                throw new SchedulingException('Invalid task lock state.');
            }
            if ($stored !== '' && (int) $stored >= $minute) {
                return TaskStatus::Skipped;
            }
            $claim = $minute . "\n";
            if (!rewind($handle) || !ftruncate($handle, 0) || fwrite($handle, $claim) !== strlen($claim) || !fflush($handle) || !fsync($handle)) {
                throw new SchedulingException('Cannot persist task claim.');
            }
            $task();
            return TaskStatus::Completed;
        } finally {
            fclose($handle);
        }
    }
}
