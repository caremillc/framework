<?php

declare(strict_types=1);

namespace Careminate\Console\Command;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use Careminate\Foundation\Application;

final class AboutCommand implements CommandInterface
{
    public function __construct(
        private readonly Application $application
    ) {
    }

    public static function name(): string
    {
        return 'about';
    }

    public static function description(): string
    {
        return 'Display application information.';
    }

    public static function usage(): string
    {
        return 'php careminate about';
    }

    public static function maxArguments(): int
    {
        return 0;
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $config = $this->application->config();

        $name = $config->get(
            'app.name',
            'Careminate'
        );

        $environment = $config->get(
            'app.environment',
            'production'
        );

        $output->writeln('Careminate Application');
        $output->writeln();

        $output->writeln(
            'Application: '
            . $this->displayValue($name)
        );

        $output->writeln(
            'Environment: '
            . $this->displayValue($environment)
        );

        $output->writeln(
            'PHP: ' . PHP_VERSION
        );

        $output->writeln(
            'Debug: '
            . (
                $config->get('app.debug') === true
                    ? 'enabled'
                    : 'disabled'
            )
        );

        $output->writeln(
            'Booted: '
            . (
                $this->application->isBooted()
                    ? 'yes'
                    : 'no'
            )
        );

        return ExitCode::Success->value;
    }

    private function displayValue(
        mixed $value
    ): string {
        if (!is_string($value)) {
            return 'unknown';
        }

        return preg_replace(
            '/[\x00-\x1F\x7F]/',
            '?',
            $value
        ) ?? 'unknown';
    }
}
