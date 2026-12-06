<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Filesystem;

use Careminate\Filesystem\Exception\InvalidPathException;
use Careminate\Filesystem\PathNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathNormalizerTest extends TestCase
{
    private PathNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new PathNormalizer();
    }

    public function testPreservesRelativePath(): void
    {
        self::assertSame(
            'reports/example.txt',
            $this->normalizer->normalize(
                'reports/example.txt'
            )
        );
    }

    public function testNormalizesWindowsSeparators(): void
    {
        self::assertSame(
            'reports/example.txt',
            $this->normalizer->normalize(
                'reports\\example.txt'
            )
        );
    }

    public function testPreservesUnicodePath(): void
    {
        self::assertSame(
            'reports/Résumé.txt',
            $this->normalizer->normalize(
                'reports/Résumé.txt'
            )
        );
    }

    public function testAllowsRootExplicitly(): void
    {
        self::assertSame(
            '',
            $this->normalizer->normalize(
                '',
                true
            )
        );
    }

    #[DataProvider('invalidPaths')]
    public function testRejectsInvalidPath(
        string $path
    ): void {
        $this->expectException(
            InvalidPathException::class
        );

        $this->normalizer->normalize($path);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPaths(): iterable
    {
        yield 'empty path' => [''];
        yield 'parent traversal' => ['../file.txt'];
        yield 'nested traversal' => ['a/../../file.txt'];
        yield 'Windows traversal' => ['a\\..\\file.txt'];
        yield 'dot segment' => ['a/./file.txt'];
        yield 'absolute Unix path' => ['/etc/example'];
        yield 'absolute Windows path' => ['C:\\example'];
        yield 'drive-relative path' => ['C:example.txt'];
        yield 'network path' => ['\\\\server\\share'];
        yield 'stream wrapper' => ['php://memory'];
        yield 'null byte' => ["a\0.txt"];
        yield 'control character' => ["a\n.txt"];
        yield 'empty segment' => ['a//file.txt'];
        yield 'trailing slash' => ['a/'];
        yield 'alternate data stream' => ['file.txt:stream'];
        yield 'reserved device' => ['CON.txt'];
        yield 'reserved serial port' => ['COM1.txt'];
        yield 'trailing dot' => ['file.'];
        yield 'trailing space' => ['file '];
        yield 'wildcard' => ['file*.txt'];
    }
}
