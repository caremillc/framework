<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

use Careminate\Filesystem\Upload\Exception\UploadException;

final readonly class UploadPolicy
{
    private const EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'application/pdf' => 'pdf',
    ];

    /** @param list<string> $allowedTypes */
    public function __construct(
        public int $maxBytes = 2097152,
        private array $allowedTypes = ['image/png', 'image/jpeg', 'application/pdf'],
    ) {
        if ($maxBytes < 1 || $maxBytes > 8388608 || $allowedTypes === []) {
            throw new \InvalidArgumentException('Invalid upload policy.');
        }
        foreach ($allowedTypes as $type) {
            if (!isset(self::EXTENSIONS[$type])) {
                throw new \InvalidArgumentException('Unsupported upload media type.');
            }
        }
    }

    public function extension(string $mime): string
    {
        if (!in_array($mime, $this->allowedTypes, true) || !isset(self::EXTENSIONS[$mime])) {
            throw new UploadException('Upload media type is not allowed.');
        }
        return self::EXTENSIONS[$mime];
    }

    public function validateSignature(string $mime, #[\SensitiveParameter] string $contents): void
    {
        $valid = match ($mime) {
            'image/png' => str_starts_with($contents, "\x89PNG\r\n\x1a\n"),
            'image/jpeg' => str_starts_with($contents, "\xff\xd8\xff"),
            'application/pdf' => str_starts_with($contents, '%PDF-'),
            default => false,
        };
        if (!$valid) {
            throw new UploadException('Invalid upload signature.');
        }
    }
}
