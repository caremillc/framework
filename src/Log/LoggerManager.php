<?php

declare(strict_types=1);

namespace Careminate\Log;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Log\Contract\LoggerManagerInterface;
use Careminate\Log\Exception\LoggingException;
use Careminate\Log\Formatter\FormatterInterface;
use Careminate\Log\Formatter\JsonFormatter;
use Careminate\Log\Formatter\LineFormatter;
use Careminate\Log\Handler\ErrorLogHandler;
use Careminate\Log\Handler\HandlerInterface;
use Careminate\Log\Handler\StreamHandler;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class LoggerManager implements LoggerManagerInterface
{
    /**
     * @var array<string, LoggerInterface>
     */
    private array $channels = [];

    public function __construct(
        private readonly RepositoryInterface $config
    ) {
    }

    public function channel(
        ?string $name = null
    ): LoggerInterface {
        $name ??= $this->defaultChannel();

        if (
            preg_match(
                '/^[a-zA-Z0-9_-]+$/D',
                $name
            ) !== 1
        ) {
            throw new LoggingException(
                'Invalid logging channel name.'
            );
        }

        return $this->channels[$name]
            ??= $this->createChannel($name);
    }

    private function defaultChannel(): string
    {
        $name = $this->config->get(
            'logging.default',
            'errorlog'
        );

        if (!is_string($name)) {
            throw new LoggingException(
                'Default logging channel must be a string.'
            );
        }

        return $name;
    }

    private function createChannel(
        string $name
    ): LoggerInterface {
        $configuration = $this->config->get(
            'logging.channels.' . $name
        );

        if (
            $configuration === null
            && $name === 'errorlog'
        ) {
            return new Logger(
                $name,
                [
                    new ErrorLogHandler(
                        new LineFormatter(),
                        Level::Warning
                    ),
                ]
            );
        }

        if (!is_array($configuration)) {
            throw new LoggingException(
                sprintf(
                    'Logging channel "%s" is not configured.',
                    $name
                )
            );
        }

        $driver = $configuration['driver'] ?? 'errorlog';

        if ($driver === 'null') {
            return new NullLogger();
        }

        $definitions = $configuration['handlers']
            ?? [$configuration];

        if (
            !is_array($definitions)
            || !array_is_list($definitions)
            || $definitions === []
        ) {
            throw new LoggingException(
                'Logging channel requires handler definitions.'
            );
        }

        $handlers = [];

        foreach ($definitions as $definition) {
            if (!is_array($definition)) {
                throw new LoggingException(
                    'Invalid logging handler configuration.'
                );
            }

            $handlers[] = $this->createHandler(
                $definition
            );
        }

        return new Logger($name, $handlers);
    }

    /**
     * @param array<array-key, mixed> $definition
     */
    private function createHandler(
        array $definition
    ): HandlerInterface {
        $driver = $definition['driver'] ?? 'errorlog';

        $level = Level::fromPsr(
            $definition['level'] ?? 'debug'
        );

        $formatter = $this->createFormatter(
            $definition['formatter'] ?? 'line'
        );

        return match ($driver) {
            'errorlog' => new ErrorLogHandler(
                $formatter,
                $level
            ),
            'file' => new StreamHandler(
                $this->filePath(
                    $definition['path'] ?? null
                ),
                $formatter,
                $level
            ),
            default => throw new LoggingException(
                'Unsupported logging handler driver.'
            ),
        };
    }

    private function createFormatter(
        mixed $formatter
    ): FormatterInterface {
        return match ($formatter) {
            'line' => new LineFormatter(),
            'json' => new JsonFormatter(),
            default => throw new LoggingException(
                'Unsupported logging formatter.'
            ),
        };
    }

    private function filePath(mixed $path): string
    {
        if (!is_string($path) || trim($path) === '') {
            throw new LoggingException(
                'Log file path must be a non-empty string.'
            );
        }

        return $path;
    }
}
