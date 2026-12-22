<?php

declare(strict_types=1);

namespace Careminate\Deployment\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Deployment\Contract\DeploymentManagerInterface;

final readonly class DeployCheckCommand implements CommandInterface
{
    public function __construct(private DeploymentManagerInterface $service)
    {
    }
    public static function name(): string
    {
        return 'deploy:check';
    }
    public static function description(): string
    {
        return 'Check production deployment readiness.';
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
        $report = $this->service->report();
        foreach ($report->results as $result) {
            $output->writeln($result->name . ': ' . ($result->passed ? 'pass' : 'fail'));
        }
        return $report->passed() ? 0 : 1;
    }
}
