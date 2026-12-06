<?php

declare(strict_types=1);

namespace Careminate\Filesystem;

use Careminate\Filesystem\Contract\AdapterInterface;
use Careminate\Filesystem\Contract\FilesystemInterface;

final class Filesystem implements FilesystemInterface
{
    public function __construct(
        private readonly AdapterInterface $adapter
    ) {
    }

    public function exists(string $path): bool
    {
        return $this->adapter->exists($path);
    }

    public function isFile(string $path): bool
    {
        return $this->adapter->isFile($path);
    }

    public function isDirectory(string $path): bool
    {
        return $this->adapter->isDirectory($path);
    }

    public function read(string $path): string
    {
        return $this->adapter->read($path);
    }

    public function write(
        string $path,
        string $contents
    ): void {
        $this->adapter->write(
            $path,
            $contents
        );
    }

    public function append(
        string $path,
        string $contents
    ): void {
        $this->adapter->append(
            $path,
            $contents
        );
    }

    /**
     * @return resource
     */
    public function readStream(string $path): mixed
    {
        return $this->adapter->readStream($path);
    }

    /**
     * @param resource $stream
     */
    public function writeStream(
        string $path,
        mixed $stream
    ): void {
        $this->adapter->writeStream(
            $path,
            $stream
        );
    }

    public function createDirectory(
        string $path
    ): void {
        $this->adapter->createDirectory($path);
    }

    /**
     * @return list<string>
     */
    public function listing(
        string $directory = ''
    ): array {
        return $this->adapter->listing(
            $directory
        );
    }

    public function size(string $path): int
    {
        return $this->adapter->size($path);
    }

    public function lastModified(
        string $path
    ): int {
        return $this->adapter->lastModified(
            $path
        );
    }

    public function copy(
        string $source,
        string $destination
    ): void {
        $this->adapter->copy(
            $source,
            $destination
        );
    }

    public function move(
        string $source,
        string $destination
    ): void {
        $this->adapter->move(
            $source,
            $destination
        );
    }

    public function delete(string $path): void
    {
        $this->adapter->delete($path);
    }

    public function deleteDirectory(
        string $path
    ): void {
        $this->adapter->deleteDirectory(
            $path
        );
    }
}
