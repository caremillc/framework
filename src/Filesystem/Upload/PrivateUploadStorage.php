<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

use Careminate\Filesystem\Upload\Exception\UploadException;
use Careminate\Filesystem\Upload\Exception\UploadNotFoundException;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

final readonly class PrivateUploadStorage
{
    private string $root;

    public function __construct(string $root, private UploadPolicy $policy = new UploadPolicy())
    {
        clearstatcache(true, $root);
        $real = realpath($root);
        if ($real === false || is_link($root) || !is_dir($real) || !is_readable($real) || !is_writable($real)) {
            throw new UploadException('Private storage is unavailable.');
        }
        $this->root = $real;
    }

    public function store(UploadedFileInterface $upload): StoredUpload
    {
        if ($upload->getError() !== UPLOAD_ERR_OK) {
            throw new UploadException('Upload did not complete.');
        }
        $declared = $upload->getSize();
        if ($declared !== null && ($declared < 1 || $declared > $this->policy->maxBytes)) {
            throw new UploadException('Invalid upload size.');
        }

        // Only the server-provided PSR-7 stream is read; never use a client path or MIME.
        $stream = $upload->getStream();
        if (!$stream->isReadable() || !$stream->isSeekable()) {
            throw new UploadException('Upload stream must be readable and seekable.');
        }
        $stream->rewind();
        $contents = '';
        while (!$stream->eof()) {
            $remaining = $this->policy->maxBytes + 1 - strlen($contents);
            if ($remaining < 1) {
                throw new UploadException('Upload exceeds size limit.');
            }
            $chunk = self::readChunk($stream, min(65536, $remaining));
            if ($chunk === null) {
                break;
            }
            $contents .= $chunk;
            if (strlen($contents) > $this->policy->maxBytes) {
                throw new UploadException('Upload exceeds size limit.');
            }
        }
        $size = strlen($contents);
        if ($size === 0 || ($declared !== null && $declared !== $size)) {
            throw new UploadException('Invalid upload size.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        if ($mime === false) {
            throw new UploadException('Upload media type could not be detected.');
        }
        $extension = $this->policy->extension($mime);
        $this->policy->validateSignature($mime, $contents);

        $key = StorageKey::generate($extension);
        $this->publish($key, $contents);
        return new StoredUpload($key, $mime, $size, hash('sha256', $contents));
    }

    /**
     * Reading changes the stream's position and can change its EOF state.
     *
     * @phpstan-impure
     */
    private static function readChunk(StreamInterface $stream, int $length): ?string
    {
        $chunk = $stream->read($length);

        if ($chunk !== '') {
            return $chunk;
        }

        if (!$stream->eof()) {
            throw new UploadException('Upload stream stalled.');
        }

        return null;
    }

    public function read(string $key): string
    {
        $path = $this->existingPath($key);
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new UploadException('Private file could not be opened.');
        }
        try {
            $stat = fstat($handle);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000
                || $stat['nlink'] > 1 || $stat['size'] > $this->policy->maxBytes || $stat['size'] < 1) {
                throw new UploadException('Invalid private file.');
            }
            $contents = stream_get_contents($handle, $this->policy->maxBytes + 1);
            if ($contents === false || strlen($contents) !== $stat['size'] || strlen($contents) > $this->policy->maxBytes) {
                throw new UploadException('Private file could not be read.');
            }
            return $contents;
        } finally {
            fclose($handle);
        }
    }

    /** Trusted maintenance operation. The caller must authorize deletion first. */
    public function delete(string $key): bool
    {
        try {
            $path = $this->existingPath($key);
        } catch (UploadNotFoundException) {
            return false;
        }
        if (!@unlink($path)) {
            throw new UploadException('Private file could not be deleted.');
        }
        return true;
    }

    private function assertRoot(): void
    {
        clearstatcache(true, $this->root);
        if (is_link($this->root) || realpath($this->root) !== $this->root || !is_dir($this->root)) {
            throw new UploadException('Private storage is unavailable.');
        }
    }

    private function path(string $key): string
    {
        StorageKey::validate($key);
        $this->assertRoot();
        return $this->root . DIRECTORY_SEPARATOR . $key;
    }

    private function existingPath(string $key): string
    {
        $path = $this->path($key);
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new UploadException('Invalid private file.');
        }
        if (!file_exists($path)) {
            throw new UploadNotFoundException('Private file not found.');
        }
        $stat = @lstat($path);
        if ($stat === false || ($stat['mode'] & 0170000) !== 0100000
            || $stat['nlink'] > 1 || realpath($path) !== $path) {
            throw new UploadException('Invalid private file.');
        }
        return $path;
    }

    private function publish(string $key, #[\SensitiveParameter] string $contents): void
    {
        $destination = $this->path($key);
        $temporary = $this->root . DIRECTORY_SEPARATOR . '.upload-' . bin2hex(random_bytes(16)) . '.tmp';
        $handle = @fopen($temporary, 'x+b');
        if ($handle === false) {
            throw new UploadException('Private temporary file could not be created.');
        }
        try {
            if (PHP_OS_FAMILY !== 'Windows' && !@chmod($temporary, 0600)) {
                throw new UploadException('Private file permissions could not be set.');
            }
            $length = strlen($contents);
            $offset = 0;
            while ($offset < $length) {
                $written = fwrite($handle, substr($contents, $offset, 65536));
                if ($written === false || $written === 0) {
                    throw new UploadException('Private file could not be written.');
                }
                $offset += $written;
            }
            if (!fflush($handle)) {
                throw new UploadException('Private file could not be flushed.');
            }
            // Close before rename, including on Windows.
            $closed = fclose($handle);
            $handle = null;
            if (!$closed) {
                throw new UploadException('Private file could not be closed.');
            }
            $this->assertRoot();
            clearstatcache(true, $destination);
            if (file_exists($destination) || is_link($destination) || !@rename($temporary, $destination)) {
                throw new UploadException('Private file could not be published.');
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (file_exists($temporary) || is_link($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
