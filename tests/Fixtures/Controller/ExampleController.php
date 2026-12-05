<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Controller;

use Careminate\Http\Exception\HttpException;
use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ExampleController
{
    public function __construct(
        private readonly ResponseFactory $responses
    ) {
    }

    public function __invoke(): ResponseInterface
    {
        return $this->responses->text(
            'Invokable controller'
        );
    }

    public function show(int $id): ResponseInterface
    {
        return $this->responses->json([
            'id' => $id,
        ]);
    }

    public function request(
        ServerRequestInterface $request
    ): string {
        return $request->getMethod();
    }

    public function injected(
        ResponseFactory $responses
    ): ResponseInterface {
        return $responses->text(
            'Action dependency injected'
        );
    }

    /**
     * @return array<string, string>
     */
    public function data(): array
    {
        return ['status' => 'ok'];
    }

    public function emptyResponse(): void
    {
    }

    public function unsupported(): int
    {
        return 42;
    }

    public function forbidden(): never
    {
        throw new HttpException(403);
    }

    protected function hidden(): string
    {
        return 'Hidden action';
    }

    public static function staticAction(): string
    {
        return 'Static action';
    }
}
