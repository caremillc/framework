<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\ResponseEmitter;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class ResponseEmitterTest extends TestCase
{
    public function testImplementsContract(): void
    {
        self::assertInstanceOf(
            ResponseEmitterInterface::class,
            new ResponseEmitter()
        );
    }

    public function testAllowsSuccessfulResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(200);

        self::assertTrue(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testAllowsCreatedResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(201);

        self::assertTrue(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testRejectsInformationalResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(100);

        self::assertFalse(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testRejectsNoContentResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(204);

        self::assertFalse(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testRejectsResetContentResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(205);

        self::assertFalse(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testRejectsNotModifiedResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(304);

        self::assertFalse(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testAllowsClientErrorResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(404);

        self::assertTrue(
            new ResponseEmitter()->allowsBody($response)
        );
    }

    public function testAllowsServerErrorResponseBody(): void
    {
        $response = new Psr17Factory()
            ->createResponse(500);

        self::assertTrue(
            new ResponseEmitter()->allowsBody($response)
        );
    }
}
