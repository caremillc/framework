<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Security\Csrf;

use Careminate\Http\ResponseFactory;
use Careminate\Security\Csrf\CsrfTokenManager;
use Careminate\Security\Csrf\Http\CsrfMiddleware;
use Careminate\Session\Contract\SessionInterface;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;
use Careminate\Tests\Fixtures\Session\MemoryStore;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class CsrfMiddlewareTest extends TestCase
{
    /** @return iterable<string, array{string, string, int}> */
    public static function cases(): iterable
    {
        yield 'safe get' => ['GET', 'none', 200];
        yield 'safe head' => ['HEAD', 'none', 200];
        yield 'safe options' => ['OPTIONS', 'none', 200];
        yield 'missing session' => ['GET', 'no-session', 403];
        yield 'missing token' => ['POST', 'none', 403];
        yield 'valid form' => ['POST', 'form', 200];
        yield 'valid header' => ['PUT', 'header', 200];
        yield 'matching sources' => ['PATCH', 'both', 200];
        yield 'conflict' => ['DELETE', 'conflict', 403];
        yield 'duplicate header' => ['POST', 'duplicate', 403];
        yield 'array token' => ['POST', 'array', 403];
        yield 'query only' => ['POST', 'query', 403];
        yield 'unknown method' => ['CUSTOM', 'none', 403];
        yield 'wrong token' => ['POST', 'wrong', 403];
        yield 'null token with header' => ['POST', 'null', 403];
    }

    #[DataProvider('cases')]
    public function testRequest(string $method, string $source, int $status): void
    {
        $factory = new Psr17Factory();
        $session = new SessionManager(new MemoryStore(), new SessionOptions())->start(1000);
        $tokens = new CsrfTokenManager();
        $token = $tokens->token($session);
        $request = $factory->createServerRequest($method, 'https://example.test/');
        if ($source !== 'no-session') {
            $request = $request->withAttribute(SessionInterface::class, $session);
        }
        $request = match ($source) {
            'form' => $request->withParsedBody(['_token' => $token]),
            'header' => $request->withHeader('X-CSRF-Token', $token),
            'both' => $request->withHeader('X-CSRF-Token', $token)->withParsedBody(['_token' => $token]),
            'conflict' => $request->withHeader('X-CSRF-Token', $token)->withParsedBody(['_token' => 'wrong']),
            'duplicate' => $request->withHeader('X-CSRF-Token', [$token, $token]),
            'array' => $request->withParsedBody(['_token' => [$token]]),
            'query' => $request->withQueryParams(['_token' => $token]),
            'wrong' => $request->withHeader('X-CSRF-Token', 'wrong'),
            'null' => $request->withHeader('X-CSRF-Token', $token)->withParsedBody(['_token' => null]),
            default => $request,
        };
        $handler = $this->createMock(RequestHandlerInterface::class);
        if ($status === 200) {
            $handler->expects(self::once())->method('handle')->with($request)->willReturn($factory->createResponse());
        } else {
            $handler->expects(self::never())->method('handle');
        }
        $response = new CsrfMiddleware($tokens, new ResponseFactory($factory, $factory))->process($request, $handler);
        self::assertSame($status, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }
}
