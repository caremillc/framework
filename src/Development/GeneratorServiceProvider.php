<?php

declare(strict_types=1);

namespace Careminate\Development;

use Careminate\Console\CommandRegistry;
use Careminate\Development\Command\MakeCommandCommand;
use Careminate\Development\Command\MakeControllerCommand;
use Careminate\Development\Command\MakeEventCommand;
use Careminate\Development\Command\MakeJobCommand;
use Careminate\Development\Command\MakeListenerCommand;
use Careminate\Development\Command\MakeMiddlewareCommand;
use Careminate\Development\Command\MakeModelCommand;
use Careminate\Development\Command\MakePolicyCommand;
use Careminate\Development\Command\MakeProviderCommand;
use Careminate\Development\Command\MakeTestCommand;
use Careminate\Development\Exception\GenerationException;
use Careminate\Foundation\ServiceProvider;
use Psr\Container\ContainerInterface;

final class GeneratorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $app = $this->application();
        $this->container()->singleton(SourceGenerator::class, static function (ContainerInterface $container) use ($app): SourceGenerator {
            if (PHP_SAPI !== 'cli') {
                throw new GenerationException('Source generation is available only in CLI.');
            }
            $raw = $app->config()->get('development.generators.templates', []);
            if (!is_array($raw)) {
                throw new GenerationException('Invalid generator template configuration.');
            }
            $overrides = [];
            foreach ($raw as $kind => $path) {
                if (!is_string($kind) || !is_string($path)
                    || GeneratorKind::tryFrom($kind) === null || $path === ''
                    || !self::isAbsolute($path)) {
                    throw new GenerationException('Invalid generator template configuration.');
                }
                $overrides[$kind] = $path;
            }

            return new SourceGenerator(new ExclusiveSourceWriter($app->basePath()), new TemplateRepository($overrides));
        });
    }

    public function boot(): void
    {
        // No command registration on web requests.
        if (PHP_SAPI !== 'cli') {
            return;
        }
        $registry = $this->container()->make(CommandRegistry::class);
        foreach ([
            MakeControllerCommand::class,
            MakeModelCommand::class,
            MakeMiddlewareCommand::class,
            MakeProviderCommand::class,
            MakeCommandCommand::class,
            MakeJobCommand::class,
            MakeEventCommand::class,
            MakeListenerCommand::class,
            MakePolicyCommand::class,
            MakeTestCommand::class,
        ] as $command) {
            $registry->register($command);
        }
    }

    private static function isAbsolute(string $path): bool
    {
        $path = str_replace('\\', '/', $path);

        return str_starts_with($path, '/') || preg_match('~\A[A-Za-z]:/~', $path) === 1;
    }
}
