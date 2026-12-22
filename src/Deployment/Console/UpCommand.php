<?php

declare(strict_types=1);

namespace Careminate\Deployment\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Deployment\MaintenanceMode;

final readonly class UpCommand implements CommandInterface
{
    public function __construct(private MaintenanceMode $service)
    {
    }
    public static function name(): string
    {
        return 'up';
    }
    public static function description(): string
    {
        return 'Disable maintenance mode.';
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
        $this->service->disable();
        $output->writeln('Maintenance disabled.');
        return 0;
    }
}
