<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

use Careminate\Filesystem\Upload\Exception\UploadException;

final class StorageKey
{
    public static function validate(string $key): void
    {
        if (preg_match('/\A[0-9a-f]{32}\.(?:png|jpg|pdf)\z/', $key) !== 1) {
            throw new UploadException('Invalid storage key.');
        }
    }

    public static function generate(string $extension): string
    {
        $key = bin2hex(random_bytes(16)) . '.' . $extension;
        self::validate($key);
        return $key;
    }
}
