<?php

declare(strict_types=1);

namespace Careminate\Console\Output;

use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\ConsoleException;

final class StreamOutput implements OutputInterface
{
    public function write(string $message): void
    {
        $this->writeTo(STDOUT, $message);
    }

    public function writeln(string $message = ''): void
    {
        $this->write(
            $message . PHP_EOL
        );
    }

    public function error(string $message): void
    {
        $this->writeTo(
            STDERR,
            $message . PHP_EOL
        );
    }

    /**
     * @param resource $stream
     */
    private function writeTo(
        mixed $stream,
        string $message
    ): void {
        $offset = 0;
        $length = strlen($message);

        while ($offset < $length) {
            $written = @fwrite(
                $stream,
                substr($message, $offset)
            );

            if (
                $written === false
                || $written === 0
            ) {
                throw new ConsoleException(
                    'Unable to write console output.'
                );
            }

            $offset += $written;
        }
    }
}
