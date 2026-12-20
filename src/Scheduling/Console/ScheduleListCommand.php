<?php

declare(strict_types=1);

namespace Careminate\Scheduling\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Scheduling\Schedule;

final readonly class ScheduleListCommand implements CommandInterface
{
    public function __construct(private Schedule $service)
    {
    }
    public static function name(): string
    {
        return 'schedule:list';
    }
    public static function description(): string
    {
        return 'List scheduled tasks.';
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
        foreach ($this->service->tasks() as $task) {
            $output->writeln($task->name . ' | ' . $task->frequency->expression . ' | ' . $task->frequency->timezone->getName());
        }
        return 0;
    }
}
