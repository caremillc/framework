<?php

declare(strict_types=1);

namespace Careminate\Queue\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Queue\Contract\QueueStoreInterface;

final readonly class QueueFailedCommand implements CommandInterface
{
    public function __construct(private QueueStoreInterface $store)
    {
    }
    public static function name(): string
    {
        return 'queue:failed';
    }
    public static function description(): string
    {
        return 'List up to 100 failed jobs.';
    }
    public static function usage(): string
    {
        return 'queue:failed';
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
        $output->writeln(json_encode($this->store->failed(), JSON_THROW_ON_ERROR));
        return 0;
    }
}
