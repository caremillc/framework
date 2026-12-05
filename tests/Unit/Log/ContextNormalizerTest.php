<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Log\ContextNormalizer;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

final class ContextNormalizerTest extends TestCase
{
    private ContextNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new ContextNormalizer();
    }

    public function testPreservesScalarValues(): void
    {
        $context = [
            'id' => 42,
            'name' => 'Careminate',
            'price' => 19.95,
            'active' => true,
            'optional' => null,
        ];

        self::assertSame(
            $context,
            $this->normalizer->normalize($context)
        );
    }

    public function testRedactsSensitiveKeys(): void
    {
        self::assertSame(
            [
                'password' => '[REDACTED]',
                'api_key' => '[REDACTED]',
                'Authorization' => '[REDACTED]',
            ],
            $this->normalizer->normalize([
                'password' => 'example',
                'api_key' => 'example',
                'Authorization' => 'example',
            ])
        );
    }

    public function testRedactsNestedContext(): void
    {
        self::assertSame(
            [
                'request' => [
                    'token' => '[REDACTED]',
                    'id' => 42,
                ],
            ],
            $this->normalizer->normalize([
                'request' => [
                    'token' => 'example',
                    'id' => 42,
                ],
            ])
        );
    }

    public function testNormalizesExceptionSafely(): void
    {
        self::assertSame(
            [
                'exception' => [
                    'class' => RuntimeException::class,
                    'code' => 42,
                ],
            ],
            $this->normalizer->normalize([
                'exception' => new RuntimeException(
                    'Private detail.',
                    42
                ),
            ])
        );
    }

    public function testNormalizesObjectWithoutSerialization(): void
    {
        self::assertSame(
            [
                'object' => [
                    'class' => stdClass::class,
                ],
            ],
            $this->normalizer->normalize([
                'object' => new stdClass(),
            ])
        );
    }

    public function testNormalizesNonFiniteFloats(): void
    {
        self::assertSame(
            [
                'infinite' => '[NON_FINITE_FLOAT]',
                'nan' => '[NON_FINITE_FLOAT]',
            ],
            $this->normalizer->normalize([
                'infinite' => INF,
                'nan' => NAN,
            ])
        );
    }

    public function testLimitsRecursiveArrayDepth(): void
    {
        $context = [
            'a' => [
                'b' => [
                    'c' => [
                        'd' => [
                            'e' => ['value' => 42],
                        ],
                    ],
                ],
            ],
        ];

        $result = $this->normalizer->normalize(
            $context
        );

        self::assertSame(
            [
                'a' => [
                    'b' => [
                        'c' => [
                            'd' => [
                                'e' => ['[MAX_DEPTH]'],
                            ],
                        ],
                    ],
                ],
            ],
            $result
        );
    }

    public function testLimitsArrayItems(): void
    {
        $result = $this->normalizer->normalize(
            range(1, 150)
        );

        self::assertCount(101, $result);

        self::assertContains(
            '[TRUNCATED]',
            $result
        );
    }

    public function testTruncatesLongContextStrings(): void
    {
        self::assertSame(
            [
                'message' => str_repeat('a', 8192)
                    . '[TRUNCATED]',
            ],
            $this->normalizer->normalize([
                'message' => str_repeat('a', 9000),
            ])
        );
    }

    public function testNormalizesResources(): void
    {
        $resource = fopen('php://memory', 'w+b');

        if ($resource === false) {
            self::fail('Unable to create test stream.');
        }

        try {
            self::assertSame(
                ['resource' => '[RESOURCE:stream]'],
                $this->normalizer->normalize([
                    'resource' => $resource,
                ])
            );
        } finally {
            fclose($resource);
        }
    }
}
