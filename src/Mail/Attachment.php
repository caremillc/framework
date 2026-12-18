<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Exception\MailException;

final readonly class Attachment
{
    public function __construct(public string $name, public string $contents)
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,127}\z/', $name) !== 1
            || strlen($contents) > 5 * 1024 * 1024) {
            throw new MailException('Invalid attachment.');
        }
    }
    /** Load only a trusted application-selected path. */
    public static function fromFile(string $path, string $name): self
    {
        if (!is_file($path) || is_link($path)) {
            throw new MailException('Attachment unavailable.');
        }
        $contents = @file_get_contents($path, false, null, 0, 5 * 1024 * 1024 + 1);
        if ($contents === false) {
            throw new MailException('Attachment unavailable.');
        }
        return new self($name, $contents);
    }
}
