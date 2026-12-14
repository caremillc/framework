<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Validation\Contract\ValidatorInterface;
use Psr\Container\ContainerInterface;

final class ValidationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(ValidatorFactory::class, static fn (ContainerInterface $c): ValidatorFactory => new ValidatorFactory());
        $container->alias(ValidatorInterface::class, ValidatorFactory::class);
        $container->alias('validator', ValidatorFactory::class);
        $container->singleton(DatabaseRules::class, static function (ContainerInterface $c): DatabaseRules {
            $database = $c->get(ConnectionManagerInterface::class);
            if (!$database instanceof ConnectionManagerInterface) {
                throw new \LogicException('Invalid database manager.');
            }
            return new DatabaseRules($database);
        });
    }
}
