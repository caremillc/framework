<?php

declare(strict_types=1);

namespace Careminate\Http;

use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Foundation\Application;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Handler\RoutingRequestHandler;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class Kernel implements KernelInterface
{
    public function __construct(
        private readonly Application $application,
        private readonly RequestFactoryInterface $requests,
        private readonly ResponseFactory $responses,
        private readonly ResponseEmitterInterface $emitter,
        private readonly PipelineInterface $pipeline,
        private readonly RoutingRequestHandler $handler,
        private readonly ExceptionHandlerInterface $exceptions
    ) {
    }

    public function handle(
        ServerRequestInterface $request
    ): ResponseInterface {
        try {
            $this->application->boot();

            return $this->pipeline->process(
                $request,
                $this->handler
            );
        } catch (Throwable $exception) {
            return $this->failureResponse(
                $exception,
                $request
            );
        }
    }

    public function run(): void
    {
        try {
            $request = $this->requests->capture();
        } catch (Throwable $exception) {
            $this->emitter->emit(
                $this->failureResponse($exception),
                ($_SERVER['REQUEST_METHOD'] ?? null) === 'HEAD'
            );

            return;
        }

        $response = $this->handle($request);

        $this->emitter->emit(
            $response,
            $request->getMethod() === 'HEAD'
        );
    }

    private function failureResponse(
        Throwable $exception,
        ?ServerRequestInterface $request = null
    ): ResponseInterface {
        try {
            return $this->exceptions->handle(
                $exception,
                $request
            );
        } catch (Throwable) {
            return $this->responses->text(
                '500 Internal Server Error',
                500
            )->withHeader(
                'Cache-Control',
                'no-store'
            )->withHeader(
                'X-Content-Type-Options',
                'nosniff'
            );
        }
    }
}
