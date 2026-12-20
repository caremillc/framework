<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Exception\MailException;

final readonly class Attachment
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(public string $name, #[\SensitiveParameter] public string $contents)
    {
        self::validateName($name);
        if (strlen($contents) > self::MAX_BYTES) {
            throw new MailException('Invalid attachment.');
        }
    }

    private static function validateName(string $name): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,127}\z/', $name) !== 1
            || str_ends_with($name, '.')
            || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(?:\.|\z)/i', $name) === 1) {
            throw new MailException('Invalid attachment name.');
        }
    }

    /** Trusted application-selected directory and authorized, single-component filename. */
    public static function fromDirectory(string $directory, string $filename): self
    {
        self::validateName($filename);
        $root = realpath($directory);
        if ($root === false || !is_dir($root)) {
            throw new MailException('Attachment unavailable.');
        }
        $path = $root.DIRECTORY_SEPARATOR.$filename;
        $resolved = realpath($path);
        if ($resolved === false || is_link($path) || dirname($resolved) !== $root) {
            throw new MailException('Attachment unavailable.');
        }

        return self::fromFile($path, $filename);
    }

    /** Trusted application-selected path only; never supply a request path. */
    public static function fromFile(string $path, string $name): self
    {
        self::validateName($name);
        if (str_contains($path, "\0") || str_contains($path, '://') || is_link($path) || !is_file($path)) {
            throw new MailException('Attachment unavailable.');
        }
        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            throw new MailException('Attachment unavailable.');
        }
        try {
            $stat = fstat($stream);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['size'] > self::MAX_BYTES) {
                throw new MailException('Attachment unavailable.');
            }
            $contents = stream_get_contents($stream, self::MAX_BYTES + 1);
            if ($contents === false) {
                throw new MailException('Attachment unavailable.');
            }

            return new self($name, $contents);
        } finally {
            fclose($stream);
        }
    }
}
