<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Deployment\Contract\DeploymentCheckInterface;

final readonly class PrivatePermissionsCheck implements DeploymentCheckInterface
{
    /** @param list<string> $directories Absolute trusted storage paths. */
    public function __construct(private string $basePath, private array $directories)
    {
    }

    public static function directoryModeAllowed(int $mode): bool
    {
        return ($mode & 0007) === 0;
    }

    public static function secretModeAllowed(int $mode): bool
    {
        return ($mode & 0037) === 0 && ($mode & 0100) === 0;
    }

    public function check(): bool
    {
        // PHP mode bits cannot verify Windows ACLs.
        if (PHP_OS_FAMILY === 'Windows' || $this->directories === []) {
            return false;
        }
        try {
            $root = realpath($this->basePath);
            if ($root === false) {
                return false;
            }
            $public = realpath($root.DIRECTORY_SEPARATOR.'public');
            if ($public === false) {
                return false;
            }
            foreach ($this->directories as $directory) {
                clearstatcache(true, $directory);
                $canonical = realpath($directory);
                if ($canonical === false || is_link($directory) || !is_dir($canonical)
                    || $canonical === $public || str_starts_with($canonical, $public.DIRECTORY_SEPARATOR)
                    || str_starts_with($public, rtrim($canonical, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
                    || !is_readable($canonical) || !is_writable($canonical)) {
                    return false;
                }
                $mode = fileperms($canonical);
                if ($mode === false || !self::directoryModeAllowed($mode)) {
                    return false;
                }
            }
            foreach (new \DirectoryIterator($root) as $file) {
                $name = strtolower($file->getFilename());
                if (!str_starts_with($name, '.env') || in_array($name, ['.env.example', '.env.dist'], true)) {
                    continue;
                }
                if ($file->isLink() || !$file->isFile()) {
                    return false;
                }
                $mode = fileperms($file->getPathname());
                if ($mode === false || !self::secretModeAllowed($mode)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
