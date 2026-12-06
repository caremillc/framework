<?php

declare(strict_types=1);

namespace Careminate\Filesystem;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Filesystem\Adapter\LocalAdapter;
use Careminate\Filesystem\Contract\FilesystemInterface;
use Careminate\Filesystem\Contract\FilesystemManagerInterface;
use Careminate\Filesystem\Exception\FilesystemException;

final class FilesystemManager implements FilesystemManagerInterface
{
    /**
     * @var array<string, FilesystemInterface>
     */
    private array $disks = [];

    public function __construct(
        private readonly RepositoryInterface $config,
        private readonly PathNormalizer $normalizer =
            new PathNormalizer()
    ) {
    }

    public function disk(
        ?string $name = null
    ): FilesystemInterface {
        $name ??= $this->defaultDisk();

        if (
            preg_match(
                '/^[a-zA-Z0-9_-]+$/D',
                $name
            ) !== 1
        ) {
            throw new FilesystemException(
                'Invalid filesystem disk name.'
            );
        }

        return $this->disks[$name]
            ??= $this->createDisk($name);
    }

    private function defaultDisk(): string
    {
        $name = $this->config->get(
            'filesystems.default',
            'local'
        );

        if (!is_string($name)) {
            throw new FilesystemException(
                'Default filesystem disk must be a string.'
            );
        }

        return $name;
    }

    private function createDisk(
        string $name
    ): FilesystemInterface {
        $configuration = $this->config->get(
            'filesystems.disks.' . $name
        );

        if (!is_array($configuration)) {
            throw new FilesystemException(
                sprintf(
                    'Filesystem disk "%s" is not configured.',
                    $name
                )
            );
        }

        $driver = $configuration['driver'] ?? 'local';

        if ($driver !== 'local') {
            throw new FilesystemException(
                'Unsupported filesystem driver.'
            );
        }

        $root = $configuration['root'] ?? null;

        if (
            !is_string($root)
            || trim($root) === ''
            || str_contains($root, "\0")
            || str_contains($root, '://')
        ) {
            throw new FilesystemException(
                'Filesystem disk root must be a valid path.'
            );
        }

        if (!$this->isAbsolute($root)) {
            throw new FilesystemException(
                'Filesystem disk root must be absolute.'
            );
        }

        return new Filesystem(
            new LocalAdapter(
                $root,
                $this->normalizer
            )
        );
    }

    private function isAbsolute(string $path): bool
    {
        $path = str_replace('\\', '/', $path);

        if (PHP_OS_FAMILY === 'Windows') {
            return preg_match(
                '~^[a-zA-Z]:/~D',
                $path
            ) === 1;
        }

        return str_starts_with($path, '/');
    }
}
