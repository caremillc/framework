<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Validation;

use Careminate\Database\DatabaseServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Validation\Contract\ValidatorInterface;
use Careminate\Validation\DatabaseRules;
use Careminate\Validation\ValidationServiceProvider;
use Careminate\Validation\ValidatorFactory;
use PHPUnit\Framework\TestCase;

final class ValidationServiceProviderTest extends TestCase
{
    public function testRegistersValidationServices(): void
    {
        $app = new Application(dirname(__DIR__, 3));
        $app->register(DatabaseServiceProvider::class);
        $app->register(ValidationServiceProvider::class);
        $container = $app->container();
        $factory = $container->make(ValidatorFactory::class);
        self::assertSame($factory, $container->get(ValidatorInterface::class));
        self::assertSame($factory, $container->get('validator'));
        self::assertInstanceOf(DatabaseRules::class, $container->get(DatabaseRules::class));
    }
}
