<?php

declare(strict_types=1);

namespace Careminate\Scheduling\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Scheduling\Contract\SchedulerInterface;
use Careminate\Scheduling\TaskStatus;

final readonly class ScheduleRunCommand implements CommandInterface
{
    public function __construct(private SchedulerInterface $service)
    {
    }
    public static function name(): string
    {
        return 'schedule:run';
    }
    public static function description(): string
    {
        return 'Run scheduled tasks.';
    }
    public static function usage(): string
    {
        return self::name();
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
        $failed = false;
        foreach ($this->service->run() as $result) {
            $output->writeln($result->name . ': ' . $result->status->value);
            $failed = $failed || $result->status === TaskStatus::Failed;
        }
        return $failed ? 1 : 0;
    }
}
