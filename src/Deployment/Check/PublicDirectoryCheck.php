<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Deployment\Contract\DeploymentCheckInterface;

final readonly class PublicDirectoryCheck implements DeploymentCheckInterface
{
    private const MAX_ENTRIES = 10000;
    private const MAX_DEPTH = 32;

    public function __construct(private string $basePath)
    {
    }

    public function check(): bool
    {
        try {
            $root = realpath($this->basePath);
            if ($root === false) {
                return false;
            }
            $public = $root.DIRECTORY_SEPARATOR.'public';
            if (is_link($public) || !is_dir($public) || realpath($public) !== $public
                || !is_file($public.DIRECTORY_SEPARATOR.'index.php') || !self::safeMode($public)) {
                return false;
            }
            $count = 0;
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($public, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST,
            );
            foreach ($files as $file) {
                /** @var \SplFileInfo $file */
                if (++$count > self::MAX_ENTRIES
                    || $files->getDepth() > self::MAX_DEPTH || $file->isLink() || !self::safeMode($file->getPathname())) {
                    return false;
                }
                $name = strtolower($file->getFilename());
                if (str_starts_with($name, '.') && !($name === '.well-known' && $file->isDir())
                    && !($name === '.htaccess' && $file->isFile())) {
                    return false;
                }
                if ($file->isDir()) {
                    if (in_array($name, ['vendor', 'storage', 'config', 'bootstrap', 'framework', 'database', 'tests'], true)) {
                        return false;
                    }
                    continue;
                }
                if (!$file->isFile() || !is_readable($file->getPathname())) {
                    return false;
                }
                if ($file->getPathname() === $public.DIRECTORY_SEPARATOR.'index.php') {
                    continue;
                }
                if (in_array($name, ['composer.json', 'composer.lock', 'phpunit.xml', 'phpunit.xml.dist', 'web.config'], true)
                    || preg_match('/(?:\.(?:php[0-9]*|phtml|phar|inc|ini|log|sql|sqlite[0-9]*|bak|old|pem|key|env)(?:\.|$)|~$)/i', $name) === 1) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private static function safeMode(string $path): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }
        $mode = fileperms($path);

        return $mode !== false && ($mode & 0022) === 0;
    }
}
