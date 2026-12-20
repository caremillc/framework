<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Filesystem\Upload;

use Careminate\Filesystem\Upload\Exception\UploadException;
use Careminate\Filesystem\Upload\StorageKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StorageKeyTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function invalidKeys(): iterable
    {
        yield 'parent' => ['../secret.pdf'];
        yield 'windows traversal' => ['..\\secret.pdf'];
        yield 'absolute' => ['/etc/secret.pdf'];
        yield 'drive' => ['C:\\secret.pdf'];
        yield 'encoded traversal' => ['%2e%2e%2fsecret.pdf'];
        yield 'wrapper' => ['php://filter'];
        yield 'alternate data stream' => [str_repeat('a', 32) . '.pdf:other'];
        yield 'null byte' => [str_repeat('a', 32) . ".pdf\0"];
        yield 'executable extension' => [str_repeat('a', 32) . '.php'];
    }

    #[DataProvider('invalidKeys')]
    public function testRejectsUnsafeKeys(string $key): void
    {
        $this->expectException(UploadException::class);
        StorageKey::validate($key);
    }

    public function testGeneratesRandomOpaqueKeys(): void
    {
        $first = StorageKey::generate('png');
        $second = StorageKey::generate('png');
        self::assertMatchesRegularExpression('/\A[0-9a-f]{32}\.png\z/', $first);
        self::assertNotSame($first, $second);
    }
}
