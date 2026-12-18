<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Exception\QueueException;

final readonly class JobFactory
{
    public function __construct(private JobRegistry $registry)
    {
    }
    /** @param array<string, mixed> $payload */
    public function make(string $name, array $payload, ?RetryPolicy $policy = null): JobEnvelope
    {
        $this->registry->handler($name);
        self::validate($payload, 0);
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION, 32);
        if (strlen($json) > 65536) {
            throw new QueueException('Job payload exceeds limit.');
        }
        return new JobEnvelope(bin2hex(random_bytes(16)), $name, $json, 0, $policy ?? new RetryPolicy());
    }
    private static function validate(mixed $value, int $depth): void
    {
        if ($depth > 24) {
            throw new QueueException('Job payload nesting exceeds limit.');
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                self::validate($item, $depth + 1);
            }
        } elseif ($value !== null && !is_scalar($value)) {
            throw new QueueException('Job payload must contain JSON values.');
        }
    }
}
