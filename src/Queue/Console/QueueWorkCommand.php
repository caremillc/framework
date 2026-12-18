<?php

declare(strict_types=1);

namespace Careminate\Queue\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Queue\Worker;

final readonly class QueueWorkCommand implements CommandInterface
{
    public function __construct(private Worker $worker)
    {
    }
    public static function name(): string
    {
        return 'queue:work';
    }
    public static function description(): string
    {
        return 'Process up to 100 currently available jobs.';
    }
    public static function usage(): string
    {
        return 'queue:work';
    }
    public static function maxArguments(): int
    {
        return 0;
    }
    /** @return array<string, bool> */
    public static function options(): array
    {
        return [];
    }
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        while ($count < 100 && $this->worker->runOne()) {
            ++$count;
        } $output->writeln('Processed: ' . $count);
        return 0;
    }
}
