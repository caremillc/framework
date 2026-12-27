<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Deployment;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Exception\DeploymentException;
use Careminate\Deployment\ProductionGuard;
use PHPUnit\Framework\TestCase;

final class ProductionGuardTest extends TestCase
{
    private function guard(mixed $environment, mixed $debug): ProductionGuard
    {
        $config = $this->createStub(RepositoryInterface::class);
        $config->method('get')->willReturnCallback(static fn (string $key): mixed => match ($key) {
            'app.environment' => $environment,
            'app.debug' => $debug,
            default => null,
        });

        return new ProductionGuard($config);
    }

    public function testProductionDebugRejected(): void
    {
        $this->expectException(DeploymentException::class);
        $this->guard('production', true)->enforce();
    }

    public function testStagingDebugRejected(): void
    {
        $this->expectException(DeploymentException::class);
        $this->guard('staging', true)->enforce();
    }

    public function testUnknownEnvironmentRejected(): void
    {
        $this->expectException(DeploymentException::class);
        $this->guard('prod', false)->enforce();
    }

    public function testStringBooleanRejected(): void
    {
        $this->expectException(DeploymentException::class);
        $this->guard('production', 'false')->enforce();
    }

    public function testValidEnvironmentsAccepted(): void
    {
        $this->guard('production', false)->enforce();
        $this->guard('local', true)->enforce();
        $this->addToAssertionCount(1);
    }
}
