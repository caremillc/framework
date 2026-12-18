<?php

declare(strict_types=1);

namespace Careminate\Queue\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Queue\Contract\QueueStoreInterface;

final readonly class QueueRetryCommand implements CommandInterface
{
    public function __construct(private QueueStoreInterface $store)
    {
    }
    public static function name(): string
    {
        return 'queue:retry';
    }
    public static function description(): string
    {
        return 'Requeue a failed job.';
    }
    public static function usage(): string
    {
        return 'queue:retry <id>';
    }
    public static function maxArguments(): int
    {
        return 1;
    }
    /** @return array<string, bool> */
    public static function options(): array
    {
        return [];
    }
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = $input->argument(0);
        if ($id === null || preg_match("/\A[0-9a-f]{32}\z/", $id) !== 1) {
            $output->error('Invalid job ID.');
            return 2;
        } if (!$this->store->retry($id, time())) {
            $output->error('Failed job not found.');
            return 1;
        } $output->writeln('Job requeued.');
        return 0;
    }
}
