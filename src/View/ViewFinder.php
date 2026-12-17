<?php

declare(strict_types=1);

namespace Careminate\View;

use Careminate\View\Exception\ViewException;
use Careminate\View\Exception\ViewNotFoundException;

final readonly class ViewFinder
{
    private string $root;

    public function __construct(string $directory)
    {
        $path = realpath($directory);
        if ($path === false || !is_dir($path)) {
            throw new ViewException('View directory is unavailable.');
        }
        $this->root = rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
    }

    public function find(string $name): string
    {
        if (strlen($name) > 255 || preg_match('/\A[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\z/', $name) !== 1) {
            throw new ViewException('Invalid view name.');
        }
        clearstatcache(true);
        $path = realpath($this->root . str_replace('.', DIRECTORY_SEPARATOR, $name) . '.php');
        if ($path === false || !is_file($path) || !is_readable($path)) {
            throw new ViewNotFoundException('View not found: ' . $name);
        }
        $root = $this->root;
        $candidate = $path;
        if (DIRECTORY_SEPARATOR === '\\') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }
        if (!str_starts_with($candidate, $root)) {
            throw new ViewException('View is outside the configured directory.');
        }
        return $path;
    }
}
