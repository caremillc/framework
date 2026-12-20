<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

/** Persist these server-generated fields alongside your authorization record. */
final readonly class StoredUpload
{
    public function __construct(
        public string $key,
        public string $mime,
        public int $size,
        public string $sha256,
    ) {
        StorageKey::validate($key);
        $extension = match ($mime) {
            'image/png' => '.png',
            'image/jpeg' => '.jpg',
            'application/pdf' => '.pdf',
            default => '',
        };
        if ($extension === '' || !str_ends_with($key, $extension) || $size < 1 || $size > 8388608
            || preg_match('/\A[0-9a-f]{64}\z/', $sha256) !== 1) {
            throw new \InvalidArgumentException('Invalid stored upload metadata.');
        }
    }
}
