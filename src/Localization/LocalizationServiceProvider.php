<?php

declare(strict_types=1);

namespace Careminate\Localization;

use Careminate\Foundation\ServiceProvider;
use Careminate\Localization\Contract\LocaleResolverInterface;
use Careminate\Localization\Contract\TranslationLoaderInterface;
use Careminate\Localization\Contract\TranslatorInterface;
use Careminate\Localization\Exception\LocalizationException;
use Careminate\Localization\Loader\FileLoader;
use Psr\Container\ContainerInterface;

final class LocalizationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $app = $this->application();
        $root = $app->basePath() . '/resources/lang';
        $default = $app->config()->get('localization.default', 'en');
        $fallback = $app->config()->get('localization.fallback', 'en');
        $raw = $app->config()->get('localization.supported', ['en','ar']);
        if (!is_string($default) || !is_string($fallback) || !is_array($raw)) {
            throw new LocalizationException('Invalid localization configuration.');
        }
        $supported = [];
        foreach ($raw as $value) {
            if (!is_string($value)) {
                throw new LocalizationException('Invalid supported locale.');
            }
            $supported[] = (new Locale($value))->value;
        }
        $default = (new Locale($default))->value;
        $fallback = (new Locale($fallback))->value;
        if (!in_array($default, $supported, true) || !in_array($fallback, $supported, true)) {
            throw new LocalizationException('Unsupported default or fallback locale.');
        }
        $container->singleton(FileLoader::class, static fn (ContainerInterface $c): FileLoader => new FileLoader($root));
        $container->alias(TranslationLoaderInterface::class, FileLoader::class);
        $container->singleton(TranslationRepository::class, static fn (ContainerInterface $c): TranslationRepository => new TranslationRepository($container->make(TranslationLoaderInterface::class)));
        $container->singleton(Translator::class, static fn (ContainerInterface $c): Translator => new Translator($container->make(TranslationRepository::class), $default, $fallback));
        $container->singleton(LocaleResolver::class, static fn (ContainerInterface $c): LocaleResolver => new LocaleResolver($supported, $default));
        $container->alias(TranslatorInterface::class, Translator::class);
        $container->alias(LocaleResolverInterface::class, LocaleResolver::class);
        $container->alias('translator', Translator::class);
    }
}
