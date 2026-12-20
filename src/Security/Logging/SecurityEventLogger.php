<?php

declare(strict_types=1);

namespace Careminate\Security\Logging;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/** Opt-in audit logger with fixed messages and explicitly allowed metadata. */
final readonly class SecurityEventLogger
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    /** @param array<string, mixed> $context */
    public function record(SecurityEvent $event, #[\SensitiveParameter] array $context = []): void
    {
        $safe = [];
        $status = $context['status_code'] ?? null;
        if (is_int($status) && $status >= 100 && $status <= 599) {
            $safe['status_code'] = $status;
        }
        // Deliberately discard arbitrary strings, nested objects, exceptions,
        // request data and unknown keys. Never interpolate supplied context.
        $level = match ($event) {
            SecurityEvent::UnhandledException, SecurityEvent::KeyConfigurationRejected => LogLevel::ERROR,
            default => LogLevel::WARNING,
        };
        $this->logger->log($level, $event->value, $safe);
    }
}
