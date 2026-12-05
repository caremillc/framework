<?php

declare(strict_types=1);

namespace Careminate\Log;

use Careminate\Log\Handler\HandlerInterface;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Psr\Log\AbstractLogger;
use Stringable;
use Throwable;

final class Logger extends AbstractLogger
{
    /**
     * @param list<HandlerInterface> $handlers
     */
    public function __construct(
        private readonly string $channel,
        private readonly array $handlers,
        private readonly ContextNormalizer $normalizer =
            new ContextNormalizer()
    ) {
        if (
            preg_match(
                '/^[a-zA-Z0-9_.-]+$/D',
                $channel
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid logger channel name.'
            );
        }
    }

    /**
     * @param mixed[] $context
     */
    public function log(
        mixed $level,
        string|Stringable $message,
        array $context = []
    ): void {
        $severity = Level::fromPsr($level);

        $handlers = [];

        foreach ($this->handlers as $handler) {
            if ($handler->accepts($severity)) {
                $handlers[] = $handler;
            }
        }

        if ($handlers === []) {
            return;
        }

        $context = $this->normalizer->normalize(
            $context
        );

        try {
            $message = (string) $message;
        } catch (Throwable) {
            $message = '[UNPRINTABLE_MESSAGE]';
        }

        $record = new LogRecord(
            new DateTimeImmutable(
                'now',
                new DateTimeZone('UTC')
            ),
            $this->channel,
            $severity,
            $this->interpolate(
                $message,
                $context
            ),
            $context
        );

        $failure = null;

        foreach ($handlers as $handler) {
            try {
                $handler->handle($record);
            } catch (Throwable $exception) {
                $failure ??= $exception;
            }
        }

        if ($failure !== null) {
            throw $failure;
        }
    }

    /**
     * @param array<array-key, mixed> $context
     */
    private function interpolate(
        string $message,
        array $context
    ): string {
        $replacements = [];

        foreach ($context as $key => $value) {
            if ($value === null) {
                $value = 'null';
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            } elseif (is_scalar($value)) {
                $value = (string) $value;
            } else {
                continue;
            }

            $replacements['{' . $key . '}'] = $value;
        }

        return strtr($message, $replacements);
    }
}
