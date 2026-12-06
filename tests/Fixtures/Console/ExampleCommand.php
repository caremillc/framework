<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Console;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use RuntimeException;

final class ExampleCommand implements CommandInterface
{
    public function __construct(
        private readonly RepositoryInterface $config
    ) {
    }

    public static function name(): string
    {
        return 'example:greet';
    }

    public static function description(): string
    {
        return 'Display an example greeting.';
    }

    public static function usage(): string
    {
        return 'php careminate example:greet '
            . '[name] [--uppercase] [--fail]';
    }

    public static function maxArguments(): int
    {
        return 1;
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [
            'uppercase' => false,
            'fail' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        if ($input->hasOption('fail')) {
            throw new RuntimeException(
                'Private command failure detail.'
            );
        }

        $default = $this->config->get(
            'app.name',
            'Careminate'
        );

        if (!is_string($default)) {
            $default = 'Careminate';
        }

        $name = $input->argument(
            0,
            $default
        ) ?? $default;

        $message = 'Hello, ' . $name;

        if ($input->hasOption('uppercase')) {
            $message = strtoupper($message);
        }

        $output->writeln($message);

        return ExitCode::Success->value;
    }
}
