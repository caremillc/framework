<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Deployment;

use Careminate\Deployment\Contract\DeploymentCheckInterface;
use Careminate\Deployment\DeploymentManager;
use Careminate\Deployment\Exception\DeploymentException;
use Careminate\Deployment\MaintenanceMode;
use PHPUnit\Framework\TestCase;

final class DeploymentTest extends TestCase
{
    public function testEmpty(): void
    {
        self::assertFalse((new DeploymentManager())->report()->passed());
    }
    public function testPass(): void
    {
        $manager = new DeploymentManager();
        $manager->register('ok', static fn (): DeploymentCheckInterface => new class () implements DeploymentCheckInterface {
            public function check(): bool
            {
                return true;
            }
        });
        self::assertTrue($manager->report()->passed());
    }
    public function testFailureIsolation(): void
    {
        $manager = new DeploymentManager();
        $manager->register('bad', static function (): DeploymentCheckInterface {
            throw new \RuntimeException('secret');
        });
        $manager->register('ok', static fn (): DeploymentCheckInterface => new class () implements DeploymentCheckInterface {
            public function check(): bool
            {
                return true;
            }
        });
        $report = $manager->report();
        self::assertFalse($report->passed());
        self::assertTrue($report->results[1]->passed);
    }
    public function testDuplicate(): void
    {
        $manager = new DeploymentManager();
        $factory = static fn (): DeploymentCheckInterface => new class () implements DeploymentCheckInterface {
            public function check(): bool
            {
                return true;
            }
        };
        $manager->register('ok', $factory);
        $this->expectException(DeploymentException::class);
        $manager->register('ok', $factory);
    }
    public function testMaintenance(): void
    {
        $dir = sys_get_temp_dir() . '/caremi-' . bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        $mode = new MaintenanceMode($dir);
        try {
            self::assertFalse($mode->active());
            $mode->enable();
            $mode->enable();
            self::assertTrue((new MaintenanceMode($dir))->active());
            $mode->disable();
            $mode->disable();
            self::assertFalse($mode->active());
        } finally {
            $mode->disable();
            rmdir($dir);
        }
    }
}
