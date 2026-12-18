<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Queue\Contract\QueueStoreInterface;
use Careminate\Queue\Exception\QueueException;

final readonly class DatabaseStore implements QueueStoreInterface
{
    public function __construct(private ConnectionInterface $db)
    {
    }
    private function idle(): void
    {
        if ($this->db->inTransaction() || $this->db->transactions()->isFailed()) {
            throw new QueueException('Queue worker requires an idle connection.');
        }
    }
    public function push(JobEnvelope $job, int $available): void
    {
        $this->db->execute('INSERT INTO careminate_jobs (id, name, payload, attempts, max_attempts, backoff, lease_seconds, available_at, reserved_until, token, failed_at) VALUES (?, ?, ?, 0, ?, ?, ?, ?, 0, NULL, NULL)', [$job->id, $job->name, $job->json, $job->policy->attempts, $job->policy->backoff, $job->policy->lease, $available]);
    }
    public function reserve(int $now): ?JobEnvelope
    {
        $this->idle();
        $this->db->execute('UPDATE careminate_jobs SET failed_at = ?, token = NULL WHERE failed_at IS NULL AND attempts >= max_attempts AND reserved_until <= ?', [$now, $now]);
        for ($i = 0; $i < 10; ++$i) {
            $row = $this->db->selectOne('SELECT * FROM careminate_jobs WHERE failed_at IS NULL AND available_at <= ? AND reserved_until <= ? AND attempts < max_attempts ORDER BY available_at, id LIMIT 1', [$now, $now]);
            if ($row === null) {
                return null;
            }
            $id = self::str($row, 'id');
            $attempts = self::num($row, 'attempts');
            $policy = new RetryPolicy(self::num($row, 'max_attempts'), self::num($row, 'backoff'), self::num($row, 'lease_seconds'));
            $token = bin2hex(random_bytes(16));
            $job = new JobEnvelope($id, self::str($row, 'name'), self::str($row, 'payload'), $attempts + 1, $policy, $token);
            $affected = $this->db->execute('UPDATE careminate_jobs SET attempts = attempts + 1, reserved_until = ?, token = ? WHERE id = ? AND attempts = ? AND failed_at IS NULL AND available_at <= ? AND reserved_until <= ? AND attempts < max_attempts', [$now + $policy->lease, $token, $id, $attempts, $now, $now]);
            if ($affected === 1) {
                return $job;
            }
        }
        return null;
    }
    public function complete(JobEnvelope $job): void
    {
        $this->idle();
        $this->owned($this->db->execute('DELETE FROM careminate_jobs WHERE id = ? AND token = ? AND failed_at IS NULL AND reserved_until > ?', [$job->id, $job->token, time()]));
    }
    public function release(JobEnvelope $job, int $now): void
    {
        $this->idle();
        $failed = $job->attempts >= $job->policy->attempts ? $now : null;
        $this->owned($this->db->execute('UPDATE careminate_jobs SET available_at = ?, reserved_until = 0, token = NULL, failed_at = ? WHERE id = ? AND token = ? AND failed_at IS NULL AND reserved_until > ?', [$now + $job->policy->backoff, $failed, $job->id, $job->token, $now]));
    }
    public function failed(): array
    {
        return $this->db->select('SELECT id, name, attempts, failed_at FROM careminate_jobs WHERE failed_at IS NOT NULL ORDER BY failed_at, id LIMIT 100');
    }
    public function retry(string $id, int $now): bool
    {
        $this->idle();
        return $this->db->execute('UPDATE careminate_jobs SET attempts = 0, available_at = ?, reserved_until = 0, token = NULL, failed_at = NULL WHERE id = ? AND failed_at IS NOT NULL', [$now, $id]) === 1;
    }
    private function owned(int $affected): void
    {
        if ($affected !== 1) {
            throw new QueueException('Job reservation lost.');
        }
    }
    /** @param array<string, mixed> $row */
    private static function str(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (!is_string($value)) {
            throw new QueueException('Invalid job record.');
        }
        return $value;
    }
    /** @param array<string, mixed> $row */
    private static function num(array $row, string $key): int
    {
        $value = $row[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }
        throw new QueueException('Invalid job counter.');
    }
}
