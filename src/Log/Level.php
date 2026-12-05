<?php

declare(strict_types=1);

namespace Careminate\Log;

use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;

enum Level: string
{
    case Debug = LogLevel::DEBUG;
    case Info = LogLevel::INFO;
    case Notice = LogLevel::NOTICE;
    case Warning = LogLevel::WARNING;
    case Error = LogLevel::ERROR;
    case Critical = LogLevel::CRITICAL;
    case Alert = LogLevel::ALERT;
    case Emergency = LogLevel::EMERGENCY;

    public static function fromPsr(mixed $level): self
    {
        if (!is_string($level)) {
            throw new InvalidArgumentException(
                'Logging level must be a valid PSR-3 string.'
            );
        }

        return self::tryFrom($level)
            ?? throw new InvalidArgumentException(
                'Unsupported PSR-3 logging level.'
            );
    }

    public function priority(): int
    {
        return match ($this) {
            self::Debug => 100,
            self::Info => 200,
            self::Notice => 300,
            self::Warning => 400,
            self::Error => 500,
            self::Critical => 600,
            self::Alert => 700,
            self::Emergency => 800,
        };
    }

    public function meets(self $minimum): bool
    {
        return $this->priority()
            >= $minimum->priority();
    }
}
