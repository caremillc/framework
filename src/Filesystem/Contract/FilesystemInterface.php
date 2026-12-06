<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Contract;

interface FilesystemInterface
{
    public function exists(string $path): bool;

    public function isFile(string $path): bool;

    public function isDirectory(string $path): bool;

    public function read(string $path): string;

    public function write(
        string $path,
        string $contents
    ): void;

    public function append(
        string $path,
        string $contents
    ): void;

    /**
     * @return resource
     */
    public function readStream(string $path): mixed;

    /**
     * @param resource $stream
     */
    public function writeStream(
        string $path,
        mixed $stream
    ): void;

    public function createDirectory(
        string $path
    ): void;

    /**
     * @return list<string>
     */
    public function listing(
        string $directory = ''
    ): array;

    public function size(string $path): int;

    public function lastModified(
        string $path
    ): int;

    public function copy(
        string $source,
        string $destination
    ): void;

    public function move(
        string $source,
        string $destination
    ): void;

    public function delete(string $path): void;

    public function deleteDirectory(
        string $path
    ): void;
}
