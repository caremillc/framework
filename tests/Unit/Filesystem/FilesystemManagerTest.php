<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Filesystem;

use Careminate\Config\Repository;
use Careminate\Filesystem\Contract\FilesystemInterface;
use Careminate\Filesystem\Contract\FilesystemManagerInterface;
use Careminate\Filesystem\Exception\FilesystemException;
use Careminate\Filesystem\Filesystem;
use Careminate\Filesystem\FilesystemManager;
use Careminate\Filesystem\FilesystemServiceProvider;
use Careminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FilesystemManagerTest extends TestCase
{
    private string $root;

    private Repository $config;

    private FilesystemManager $manager;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir()
            . '/careminate-disks-'
            . bin2hex(random_bytes(12));

        if (
            !mkdir($this->root, 0700)
            || !mkdir($this->root . '/local', 0700)
            || !mkdir($this->root . '/reports', 0700)
        ) {
            throw new RuntimeException(
                'Unable to create test disk roots.'
            );
        }

        $this->config = new Repository();

        $this->config->set(
            'filesystems',
            $this->configuration()
        );

        $this->manager = new FilesystemManager(
            $this->config
        );
    }

    protected function tearDown(): void
    {
        if (!isset($this->root)) {
            return;
        }

        foreach (['local', 'reports'] as $disk) {
            $directory = $this->root . '/' . $disk;

            if (!is_dir($directory)) {
                continue;
            }

            $file = $directory . '/example.txt';

            if (is_file($file)) {
                unlink($file);
            }

            rmdir($directory);
        }

        if (is_dir($this->root)) {
            rmdir($this->root);
        }
    }

    /**
     * @return array{
     *     default: string,
     *     disks: array<string, array{
     *         driver: string,
     *         root: string
     *     }>
     * }
     */
    private function configuration(): array
    {
        return [
            'default' => 'local',
            'disks' => [
                'local' => [
                    'driver' => 'local',
                    'root' => $this->root . '/local',
                ],
                'reports' => [
                    'driver' => 'local',
                    'root' => $this->root . '/reports',
                ],
            ],
        ];
    }

    private function application(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->config()->set(
            'filesystems',
            $this->configuration()
        );

        $application->register(
            FilesystemServiceProvider::class
        );

        return $application;
    }

    public function testImplementsManagerContract(): void
    {
        self::assertInstanceOf(
            FilesystemManagerInterface::class,
            $this->manager
        );
    }

    public function testResolvesDefaultDisk(): void
    {
        self::assertInstanceOf(
            Filesystem::class,
            $this->manager->disk()
        );

        self::assertSame(
            $this->manager->disk('local'),
            $this->manager->disk()
        );
    }

    public function testCachesNamedDisk(): void
    {
        self::assertSame(
            $this->manager->disk('reports'),
            $this->manager->disk('reports')
        );
    }

    public function testIsolatesNamedDisks(): void
    {
        $local = $this->manager->disk('local');

        $reports = $this->manager->disk('reports');

        $local->write(
            'example.txt',
            'Local contents'
        );

        self::assertFalse(
            $reports->exists('example.txt')
        );

        $reports->write(
            'example.txt',
            'Report contents'
        );

        self::assertSame(
            'Local contents',
            $local->read('example.txt')
        );

        self::assertSame(
            'Report contents',
            $reports->read('example.txt')
        );
    }

    public function testRespectsConfiguredDefaultDisk(): void
    {
        $this->config->set(
            'filesystems.default',
            'reports'
        );

        self::assertSame(
            $this->manager->disk('reports'),
            $this->manager->disk()
        );
    }

    public function testRejectsUnknownDisk(): void
    {
        $this->expectException(
            FilesystemException::class
        );

        $this->manager->disk('missing');
    }

    public function testRejectsInvalidDiskName(): void
    {
        $this->expectException(
            FilesystemException::class
        );

        $this->manager->disk('../invalid');
    }

    public function testRejectsUnsupportedDriver(): void
    {
        $this->config->set(
            'filesystems.disks.local.driver',
            'unsupported'
        );

        $this->expectException(
            FilesystemException::class
        );

        $this->manager->disk('local');
    }

    public function testRejectsMissingRoot(): void
    {
        $this->config->forget(
            'filesystems.disks.local.root'
        );

        $this->expectException(
            FilesystemException::class
        );

        $this->manager->disk('local');
    }

    public function testRejectsRelativeRoot(): void
    {
        $this->config->set(
            'filesystems.disks.local.root',
            'relative/storage'
        );

        $this->expectException(
            FilesystemException::class
        );

        $this->manager->disk('local');
    }

    public function testRegistersFilesystemManager(): void
    {
        $container = $this->application()
            ->container();

        self::assertInstanceOf(
            FilesystemManager::class,
            $container->get(
                FilesystemManagerInterface::class
            )
        );

        self::assertSame(
            $container->get(
                FilesystemManager::class
            ),
            $container->get(
                'filesystem.manager'
            )
        );
    }

    public function testRegistersDefaultFilesystem(): void
    {
        $container = $this->application()
            ->container();

        $filesystem = $container->make(
            FilesystemInterface::class
        );

        $manager = $container->make(
            FilesystemManagerInterface::class
        );

        self::assertSame(
            $filesystem,
            $manager->disk()
        );

        self::assertSame(
            $filesystem,
            $container->get('filesystem')
        );
    }

    public function testManagersAreApplicationScoped(): void
    {
        $first = $this->application()
            ->container()
            ->make(
                FilesystemManagerInterface::class
            );

        $second = $this->application()
            ->container()
            ->make(
                FilesystemManagerInterface::class
            );

        self::assertNotSame(
            $first,
            $second
        );
    }

    public function testApplicationBootsWithFilesystem(): void
    {
        $application = $this->application();

        $application->boot();

        $filesystem = $application->container()
            ->make(FilesystemInterface::class);

        $filesystem->write(
            'example.txt',
            'Application storage'
        );

        self::assertTrue(
            $application->isBooted()
        );

        self::assertSame(
            'Application storage',
            $filesystem->read('example.txt')
        );
    }
}
