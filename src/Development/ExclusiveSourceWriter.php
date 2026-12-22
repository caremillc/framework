<?php

declare(strict_types=1);

namespace Careminate\Development;

use Careminate\Development\Exception\GenerationException;

/** Writes only within a trusted local checkout; not a hostile multi-user sandbox. */
final readonly class ExclusiveSourceWriter
{
    private string $base;

    public function __construct(string $base)
    {
        $root = realpath($base);
        if ($root === false || !is_dir($root)) {
            throw new GenerationException('Application root does not exist.');
        }
        $this->base = $root;
    }

    public function write(string $relative, string $source, bool $dryRun = false): void
    {
        // This API is also safe when called outside SourceGenerator.
        if (strlen($relative) > 240
            || preg_match('~\A(?:[A-Za-z][A-Za-z0-9_]{0,63}/)+[A-Z][A-Za-z0-9_]{0,63}\.php\z~', $relative) !== 1
            || (!str_starts_with($relative, 'app/') && !str_starts_with($relative, 'tests/Feature/'))) {
            throw new GenerationException('Invalid source destination.');
        }

        $segments = explode('/', $relative);
        foreach ($segments as $segment) {
            if (preg_match('/\A(?:CON|PRN|AUX|NUL|COM[0-9]|LPT[0-9])(?:\.php)?\z/i', $segment) === 1) {
                throw new GenerationException('Reserved source destination.');
            }
        }
        $filename = array_pop($segments);
        $parent = $this->base;
        $virtual = false;
        foreach ($segments as $segment) {
            $next = $parent.DIRECTORY_SEPARATOR.$segment;
            if (!$virtual) {
                $this->checkCase($parent, $segment, false);
                clearstatcache(true, $next);
                if (is_link($next)) {
                    throw new GenerationException('Symbolic-link destination rejected.');
                }
                if (!is_dir($next)) {
                    if (file_exists($next)) {
                        throw new GenerationException('Destination directory is obstructed.');
                    }
                    if ($dryRun) {
                        $virtual = true;
                    } elseif (!@mkdir($next, 0755) && !is_dir($next)) {
                        throw new GenerationException('Cannot create source directory.');
                    }
                }
                if (!$virtual) {
                    $this->checkDirectory($next);
                }
            }
            $parent = $next;
        }

        if (!$virtual) {
            $this->checkCase($parent, $filename, true);
        }
        if ($dryRun) {
            return;
        }

        $this->checkDirectory($parent);
        $path = $parent.DIRECTORY_SEPARATOR.$filename;
        $handle = @fopen($path, 'xb');
        if ($handle === false) {
            throw new GenerationException('Cannot create source file; existing files are never overwritten.');
        }
        $complete = false;
        try {
            $left = $source;
            while ($left !== '') {
                $written = fwrite($handle, $left);
                if ($written === false || $written === 0) {
                    throw new GenerationException('Cannot write generated source.');
                }
                $left = substr($left, $written);
            }
            if (!fflush($handle)) {
                throw new GenerationException('Cannot flush generated source.');
            }
            $complete = true;
        } finally {
            fclose($handle);
            if (!$complete) {
                @unlink($path);
            }
        }
    }

    private function checkDirectory(string $path): void
    {
        clearstatcache(true, $path);
        $real = realpath($path);
        if ($real === false || is_link($path) || !is_dir($real)) {
            throw new GenerationException('Invalid source directory.');
        }
        $base = str_replace('\\', '/', $this->base);
        $target = str_replace('\\', '/', $real);
        $expected = str_replace('\\', '/', $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $base = strtolower($base);
            $target = strtolower($target);
            $expected = strtolower($expected);
        }
        if ($target !== $expected || !str_starts_with($target, rtrim($base, '/').'/')) {
            throw new GenerationException('Source destination escapes application root.');
        }
    }

    private function checkCase(string $directory, string $name, bool $exclusive): void
    {
        $entries = @scandir($directory);
        if ($entries === false) {
            throw new GenerationException('Cannot inspect source directory.');
        }
        foreach ($entries as $entry) {
            if (strcasecmp($entry, $name) === 0 && ($exclusive || $entry !== $name)) {
                throw new GenerationException('Existing or case-conflicting source path.');
            }
        }
    }
}
