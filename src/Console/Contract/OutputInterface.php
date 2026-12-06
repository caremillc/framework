<?php

declare(strict_types=1);

namespace Careminate\Console\Contract;

interface OutputInterface
{
    public function write(string $message): void;

    public function writeln(string $message = ''): void;

    public function error(string $message): void;
}
