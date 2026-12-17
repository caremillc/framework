<?php

declare(strict_types=1);

namespace Careminate\View;

use Careminate\Foundation\ServiceProvider;
use Careminate\View\Contract\ViewEngineInterface;
use Careminate\View\Contract\ViewFactoryInterface;
use Careminate\View\Engine\PhpEngine;
use Careminate\View\Exception\ViewException;
use Psr\Container\ContainerInterface;

final class ViewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $directory = $this->application()->basePath() . '/resources/views';
        $container->singleton(ViewFinder::class, static fn (ContainerInterface $c): ViewFinder => new ViewFinder($directory));
        $container->singleton(PhpEngine::class, static function (ContainerInterface $c): PhpEngine {
            $finder = $c->get(ViewFinder::class);
            if (!$finder instanceof ViewFinder) {
                throw new ViewException('Invalid view finder.');
            }
            return new PhpEngine($finder);
        });
        $container->alias(ViewEngineInterface::class, PhpEngine::class);
        $container->singleton(ViewFactory::class, static function (ContainerInterface $c): ViewFactory {
            $engine = $c->get(ViewEngineInterface::class);
            if (!$engine instanceof ViewEngineInterface) {
                throw new ViewException('Invalid view engine.');
            }
            return new ViewFactory($engine);
        });
        $container->alias(ViewFactoryInterface::class, ViewFactory::class);
        $container->alias('view', ViewFactory::class);
    }
}
