<?php

declare(strict_types=1);

namespace Careminate\Health\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Health\Contract\HealthManagerInterface;
use Careminate\Health\HealthStatus;

final readonly class HealthCheckCommand implements CommandInterface
{
    public function __construct(private HealthManagerInterface $health)
    {
    }
    public static function name(): string
    {
        return 'health:check';
    }
    public static function description(): string
    {
        return 'Inspect application health.';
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
        $report = $this->health->report();
        foreach ($report->checks as $check) {
            $output->writeln(sprintf('%s: %s (%.2f ms)', $check->name, $check->status->value, $check->milliseconds));
        }
        $output->writeln('Overall: ' . $report->status()->value);
        return $report->status() === HealthStatus::Unhealthy ? 1 : 0;
    }
}
