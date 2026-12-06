<?php

declare(strict_types=1);

namespace Careminate\Console\Contract;

interface KernelInterface
{
    /**
     * @param list<string> $arguments
     */
    public function handle(
        array $arguments,
        OutputInterface $output
    ): int;
}
