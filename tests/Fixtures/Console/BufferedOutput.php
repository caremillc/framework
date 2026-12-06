<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Console;

use Careminate\Console\Contract\OutputInterface;

final class BufferedOutput implements OutputInterface
{
    private string $stdout = '';

    private string $stderr = '';

    public function write(string $message): void
    {
        $this->stdout .= $message;
    }

    public function writeln(string $message = ''): void
    {
        $this->write(
            $message . PHP_EOL
        );
    }

    public function error(string $message): void
    {
        $this->stderr .= $message . PHP_EOL;
    }

    public function stdout(): string
    {
        return $this->stdout;
    }

    public function stderr(): string
    {
        return $this->stderr;
    }
}
