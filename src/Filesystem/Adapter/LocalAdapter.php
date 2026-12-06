<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Adapter;

use Careminate\Filesystem\Contract\AdapterInterface;
use Careminate\Filesystem\Exception\FileNotFoundException;
use Careminate\Filesystem\Exception\FilesystemException;
use Careminate\Filesystem\Exception\InvalidPathException;
use Careminate\Filesystem\PathNormalizer;

final class LocalAdapter implements AdapterInterface
{
    private readonly string $root;

    public function __construct(
        string $root,
        private readonly PathNormalizer $normalizer =
            new PathNormalizer()
    ) {
        $resolved = realpath($root);

        if (
            $resolved === false
            || !is_dir($resolved)
        ) {
            throw new FilesystemException(
                'Storage root must be an existing directory.'
            );
        }

        $this->root = $resolved;
    }

    public function exists(string $path): bool
    {
        return file_exists(
            $this->resolve($path)
        );
    }

    public function isFile(string $path): bool
    {
        return is_file(
            $this->resolve($path)
        );
    }

    public function isDirectory(string $path): bool
    {
        return is_dir(
            $this->resolve($path)
        );
    }

    public function read(string $path): string
    {
        $file = $this->requireFile($path);

        $contents = @file_get_contents($file);

        if ($contents === false) {
            throw new FilesystemException(
                'Unable to read storage file.'
            );
        }

        return $contents;
    }

    public function write(
        string $path,
        string $contents
    ): void {
        $this->writeContents(
            $path,
            $contents,
            false
        );
    }

    public function append(
        string $path,
        string $contents
    ): void {
        $this->writeContents(
            $path,
            $contents,
            true
        );
    }

    /**
     * @return resource
     */
    public function readStream(string $path): mixed
    {
        $file = $this->requireFile($path);

        $stream = @fopen($file, 'rb');

        if ($stream === false) {
            throw new FilesystemException(
                'Unable to open storage file for reading.'
            );
        }

        return $stream;
    }

    /**
     * @param resource $stream
     */
    public function writeStream(
        string $path,
        mixed $stream
    ): void {
        $this->validateStream($stream);

        $destination = $this->prepareFile($path);

        $output = @fopen(
            $destination,
            'c+b'
        );

        if ($output === false) {
            throw new FilesystemException(
                'Unable to open destination stream.'
            );
        }

        try {
            if (!@flock($output, LOCK_EX)) {
                throw new FilesystemException(
                    'Unable to lock destination stream.'
                );
            }

            if (
                !@ftruncate($output, 0)
                || !@rewind($output)
            ) {
                throw new FilesystemException(
                    'Unable to prepare destination stream.'
                );
            }

            while (!feof($stream)) {
                $chunk = @fread(
                    $stream,
                    8192
                );

                if ($chunk === false) {
                    throw new FilesystemException(
                        'Unable to read source stream.'
                    );
                }

                if ($chunk === '') {
                    if (feof($stream)) {
                        break;
                    }

                    throw new FilesystemException(
                        'Source stream stalled before EOF.'
                    );
                }

                $this->writeAll(
                    $output,
                    $chunk
                );
            }

            if (!@fflush($output)) {
                throw new FilesystemException(
                    'Unable to flush destination stream.'
                );
            }
        } finally {
            fclose($output);

            clearstatcache(
                true,
                $destination
            );
        }
    }

    public function createDirectory(
        string $path
    ): void {
        $directory = $this->resolve($path);

        if (is_dir($directory)) {
            return;
        }

        if (file_exists($directory)) {
            throw new FilesystemException(
                'Storage path is not a directory.'
            );
        }

        if (
            !@mkdir($directory, 0770, true)
            && !is_dir($directory)
        ) {
            throw new FilesystemException(
                'Unable to create storage directory.'
            );
        }

        $this->resolve($path);
    }

    /**
     * @return list<string>
     */
    public function listing(
        string $directory = ''
    ): array {
        $directory = $this->normalizer->normalize(
            $directory,
            true
        );

        $resolved = $this->resolve(
            $directory,
            true
        );

        if (!is_dir($resolved)) {
            throw new FilesystemException(
                'Storage directory does not exist.'
            );
        }

        $entries = @scandir($resolved);

        if ($entries === false) {
            throw new FilesystemException(
                'Unable to list storage directory.'
            );
        }

        $paths = [];

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory === ''
                ? $entry
                : $directory . '/' . $entry;

            // Do not expose unsafe or linked entries.
            $this->resolve($path);

            $paths[] = $path;
        }

        sort($paths, SORT_STRING);

        return $paths;
    }

    public function size(string $path): int
    {
        $file = $this->requireFile($path);

        $size = @filesize($file);

        if ($size === false) {
            throw new FilesystemException(
                'Unable to determine storage file size.'
            );
        }

        return $size;
    }

    public function lastModified(
        string $path
    ): int {
        $file = $this->requireFile($path);

        $modified = @filemtime($file);

        if ($modified === false) {
            throw new FilesystemException(
                'Unable to determine file modification time.'
            );
        }

        return $modified;
    }

    public function copy(
        string $source,
        string $destination
    ): void {
        $sourceFile = $this->requireFile($source);

        $destinationFile = $this->prepareFile(
            $destination
        );

        if (file_exists($destinationFile)) {
            throw new FilesystemException(
                'Destination file already exists.'
            );
        }

        if (!@copy($sourceFile, $destinationFile)) {
            throw new FilesystemException(
                'Unable to copy storage file.'
            );
        }

        clearstatcache(
            true,
            $destinationFile
        );
    }

    public function move(
        string $source,
        string $destination
    ): void {
        $sourceFile = $this->requireFile($source);

        $destinationFile = $this->prepareFile(
            $destination
        );

        if (file_exists($destinationFile)) {
            throw new FilesystemException(
                'Destination file already exists.'
            );
        }

        if (!@rename($sourceFile, $destinationFile)) {
            throw new FilesystemException(
                'Unable to move storage file.'
            );
        }

        clearstatcache(true, $sourceFile);
        clearstatcache(true, $destinationFile);
    }

    public function delete(string $path): void
    {
        $file = $this->resolve($path);

        if (!file_exists($file)) {
            return;
        }

        if (!is_file($file)) {
            throw new FilesystemException(
                'Storage path is not a file.'
            );
        }

        if (!@unlink($file)) {
            throw new FilesystemException(
                'Unable to delete storage file.'
            );
        }

        clearstatcache(true, $file);
    }

    public function deleteDirectory(
        string $path
    ): void {
        $directory = $this->resolve($path);

        if (!file_exists($directory)) {
            return;
        }

        if (!is_dir($directory)) {
            throw new FilesystemException(
                'Storage path is not a directory.'
            );
        }

        if (!@rmdir($directory)) {
            throw new FilesystemException(
                'Unable to delete storage directory. '
                . 'The directory must be empty.'
            );
        }

        clearstatcache(true, $directory);
    }

    private function resolve(
        string $path,
        bool $allowRoot = false
    ): string {
        $path = $this->normalizer->normalize(
            $path,
            $allowRoot
        );

        clearstatcache(true);

        if (is_link($this->root)) {
            throw new InvalidPathException(
                'Storage root cannot be replaced by a link.'
            );
        }

        $root = realpath($this->root);

        if (
            $root === false
            || !$this->samePath($root, $this->root)
            || !is_dir($root)
        ) {
            throw new FilesystemException(
                'Storage root is no longer available.'
            );
        }

        if ($path === '') {
            return $root;
        }

        $current = $root;

        foreach (explode('/', $path) as $segment) {
            $current = rtrim(
                $current,
                '/\\'
            ) . DIRECTORY_SEPARATOR . $segment;

            if (is_link($current)) {
                throw new InvalidPathException(
                    'Symbolic links are not permitted.'
                );
            }

            if (!file_exists($current)) {
                continue;
            }

            $resolved = realpath($current);

            if (
                $resolved === false
                || !$this->contains($resolved)
                || !$this->samePath($resolved, $current)
            ) {
                throw new InvalidPathException(
                    'Storage path resolves outside its expected location.'
                );
            }
        }

        return $current;
    }

    private function contains(string $path): bool
    {
        $root = rtrim(
            str_replace('\\', '/', $this->root),
            '/'
        );

        $path = str_replace('\\', '/', $path);

        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $path = strtolower($path);
        }

        return $path === $root
            || str_starts_with(
                $path,
                $root . '/'
            );
    }

    private function samePath(
        string $first,
        string $second
    ): bool {
        $first = str_replace('\\', '/', $first);
        $second = str_replace('\\', '/', $second);

        if (PHP_OS_FAMILY === 'Windows') {
            return strcasecmp(
                $first,
                $second
            ) === 0;
        }

        return $first === $second;
    }

    private function requireFile(
        string $path
    ): string {
        $file = $this->resolve($path);

        if (!file_exists($file)) {
            throw new FileNotFoundException(
                'Storage file does not exist.'
            );
        }

        if (!is_file($file)) {
            throw new FilesystemException(
                'Storage path is not a regular file.'
            );
        }

        return $file;
    }

    private function prepareFile(
        string $path
    ): string {
        $path = $this->normalizer->normalize(
            $path
        );

        $position = strrpos($path, '/');

        if ($position !== false) {
            $this->createDirectory(
                substr($path, 0, $position)
            );
        }

        $file = $this->resolve($path);

        if (
            file_exists($file)
            && !is_file($file)
        ) {
            throw new FilesystemException(
                'Destination is not a regular file.'
            );
        }

        return $file;
    }

    private function writeContents(
        string $path,
        string $contents,
        bool $append
    ): void {
        $file = $this->prepareFile($path);

        $stream = @fopen(
            $file,
            $append ? 'ab' : 'c+b'
        );

        if ($stream === false) {
            throw new FilesystemException(
                'Unable to open storage file for writing.'
            );
        }

        try {
            if (!@flock($stream, LOCK_EX)) {
                throw new FilesystemException(
                    'Unable to lock storage file.'
                );
            }

            if (
                !$append
                && (
                    !@ftruncate($stream, 0)
                    || !@rewind($stream)
                )
            ) {
                throw new FilesystemException(
                    'Unable to prepare storage file.'
                );
            }

            $this->writeAll(
                $stream,
                $contents
            );

            if (!@fflush($stream)) {
                throw new FilesystemException(
                    'Unable to flush storage file.'
                );
            }
        } finally {
            fclose($stream);

            clearstatcache(true, $file);
        }
    }

    private function validateStream(
        mixed $stream
    ): void {
        if (
            !is_resource($stream)
            || get_resource_type($stream) !== 'stream'
        ) {
            throw new FilesystemException(
                'A valid stream resource is required.'
            );
        }
    }

    /**
     * @param resource $stream
     */
    private function writeAll(
        mixed $stream,
        string $contents
    ): void {
        $length = strlen($contents);
        $offset = 0;

        while ($offset < $length) {
            $written = @fwrite(
                $stream,
                substr($contents, $offset)
            );

            if (
                $written === false
                || $written === 0
            ) {
                throw new FilesystemException(
                    'Unable to write complete storage contents.'
                );
            }

            $offset += $written;
        }
    }
}
