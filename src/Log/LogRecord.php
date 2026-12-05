<?php

declare(strict_types=1);

namespace Careminate\Log;

use DateTimeImmutable;

final readonly class LogRecord
{
    /**
     * @param array<array-key, mixed> $context
     */
    public function __construct(
        public DateTimeImmutable $timestamp,
        public string $channel,
        public Level $level,
        public string $message,
        public array $context = []
    ) {
    }
}
