<?php

declare(strict_types=1);

namespace Careminate\Controller;

use Careminate\Container\Container;
use Careminate\Controller\Contract\ArgumentResolverInterface;
use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Controller\Exception\ControllerDispatchException;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\RouteMatch;
use Closure;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunction;
use ReflectionMethod;
use Throwable;

final class ControllerDispatcher implements DispatcherInterface
{
    public function __construct(
        private readonly Container $container,
        private readonly ArgumentResolverInterface $arguments,
        private readonly ResponseFactory $responses
    ) {
    }

    public function dispatch(
        RouteMatch $match,
        ServerRequestInterface $request
    ): ResponseInterface {
        $action = $this->resolveAction(
            $match->route()->handler()
        );

        $arguments = $this->arguments->resolve(
            new ReflectionFunction($action),
            $request,
            $match
        );

        $result = $action(...$arguments);

        return $this->normalize($result);
    }

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     */
    private function resolveAction(
        Closure|string|array $handler
    ): Closure {
        if ($handler instanceof Closure) {
            return $handler;
        }

        if (is_string($handler)) {
            $class = $handler;
            $method = '__invoke';
        } else {
            [$class, $method] = $handler;
        }

        if (!class_exists($class)) {
            throw new ControllerDispatchException(
                sprintf(
                    'Controller "%s" does not exist.',
                    $class
                )
            );
        }

        if (
            str_starts_with(strtolower($method), '__')
            && strtolower($method) !== '__invoke'
        ) {
            throw new ControllerDispatchException(
                'Controller magic methods cannot be dispatched.'
            );
        }

        if (!method_exists($class, $method)) {
            throw new ControllerDispatchException(
                sprintf(
                    'Controller action "%s::%s" does not exist.',
                    $class,
                    $method
                )
            );
        }

        $reflection = new ReflectionMethod(
            $class,
            $method
        );

        if (
            !$reflection->isPublic()
            || $reflection->isStatic()
            || $reflection->isAbstract()
        ) {
            throw new ControllerDispatchException(
                sprintf(
                    'Controller action "%s::%s" must be a public instance method.',
                    $class,
                    $method
                )
            );
        }

        try {
            $controller = $this->container->make($class);
        } catch (Throwable $exception) {
            throw new ControllerDispatchException(
                sprintf(
                    'Failed to resolve controller "%s".',
                    $class
                ),
                0,
                $exception
            );
        }

        return $reflection->getClosure($controller);
    }

    private function normalize(
        mixed $result
    ): ResponseInterface {
        if ($result instanceof ResponseInterface) {
            return $result;
        }

        if (is_string($result)) {
            return $this->responses->text($result);
        }

        if (is_array($result)) {
            return $this->responses->json($result);
        }

        if ($result === null) {
            return $this->responses->noContent();
        }

        throw new ControllerDispatchException(
            sprintf(
                'Unsupported controller return type "%s".',
                get_debug_type($result)
            )
        );
    }
}
