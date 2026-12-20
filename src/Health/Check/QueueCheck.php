<?php

declare(strict_types=1);

namespace Careminate\Health\Check;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Health\Contract\HealthCheckInterface;

final readonly class QueueCheck implements HealthCheckInterface
{
    public function __construct(private ConnectionManagerInterface $connections, private int $maxReady = 1000, private int $maxFailed = 0)
    {
    }
    public function check(): bool
    {
        $db = $this->connections->connection();
        $now = time();
        $ready = $db->scalar('SELECT COUNT(*) FROM careminate_jobs WHERE failed_at IS NULL AND available_at <= ? AND reserved_until <= ? AND attempts < max_attempts', [$now, $now]);
        $failed = $db->scalar('SELECT COUNT(*) FROM careminate_jobs WHERE failed_at IS NOT NULL OR (attempts >= max_attempts AND reserved_until <= ?)', [$now]);
        return self::acceptable($ready, $this->maxReady) && self::acceptable($failed, $this->maxFailed);
    }
    private static function acceptable(mixed $value, int $limit): bool
    {
        return (is_int($value) || (is_string($value) && ctype_digit($value))) && (float) $value >= 0 && (float) $value <= $limit;
    }
}
