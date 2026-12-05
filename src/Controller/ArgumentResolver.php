<?php

declare(strict_types=1);

namespace Careminate\Controller;

use Careminate\Container\Container;
use Careminate\Controller\Contract\ArgumentResolverInterface;
use Careminate\Controller\Exception\ArgumentResolutionException;
use Careminate\Http\Exception\HttpException;
use Careminate\Routing\RouteMatch;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunctionAbstract;
use ReflectionNamedType;
use ReflectionParameter;
use Throwable;

final class ArgumentResolver implements ArgumentResolverInterface
{
    public function __construct(
        private readonly Container $container
    ) {
    }

    /**
     * @return list<mixed>
     */
    public function resolve(
        ReflectionFunctionAbstract $action,
        ServerRequestInterface $request,
        RouteMatch $match
    ): array {
        $arguments = [];

        foreach ($action->getParameters() as $parameter) {
            $arguments[] = $this->resolveParameter(
                $parameter,
                $request,
                $match
            );
        }

        return $arguments;
    }

    private function resolveParameter(
        ReflectionParameter $parameter,
        ServerRequestInterface $request,
        RouteMatch $match
    ): mixed {
        $name = $parameter->getName();
        $type = $parameter->getType();

        if (
            $parameter->isPassedByReference()
            || $parameter->isVariadic()
        ) {
            throw new ArgumentResolutionException(
                sprintf(
                    'Unsupported action parameter "$%s".',
                    $name
                )
            );
        }

        if (
            $type !== null
            && !$type instanceof ReflectionNamedType
        ) {
            throw new ArgumentResolutionException(
                sprintf(
                    'Unsupported type for action parameter "$%s".',
                    $name
                )
            );
        }

        $typeName = $type?->getName();

        if ($typeName === ServerRequestInterface::class) {
            return $request;
        }

        if ($typeName === RouteMatch::class) {
            return $match;
        }

        if (
            $typeName === 'array'
            && $name === 'parameters'
        ) {
            return $match->parameters();
        }

        if (
            $type !== null
            && !$type->isBuiltin()
        ) {
            return $this->resolveDependency(
                $type->getName(),
                $parameter
            );
        }

        $value = $match->parameter($name);

        if ($value !== null) {
            return $this->convert(
                $value,
                $typeName,
                $name
            );
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        if (
            $type !== null
            && $type->allowsNull()
        ) {
            return null;
        }

        throw new ArgumentResolutionException(
            sprintf(
                'Unable to resolve action parameter "$%s".',
                $name
            )
        );
    }

    private function resolveDependency(
        string $class,
        ReflectionParameter $parameter
    ): object|null {
        if (
            !class_exists($class)
            && !interface_exists($class)
        ) {
            throw new ArgumentResolutionException(
                sprintf(
                    'Unknown action dependency "%s".',
                    $class
                )
            );
        }

        if (
            !$this->container->has($class)
            && !class_exists($class)
        ) {
            if (
                $parameter->isDefaultValueAvailable()
                && $parameter->getDefaultValue() === null
            ) {
                return null;
            }

            if ($parameter->allowsNull()) {
                return null;
            }
        }

        try {
            return $this->container->make($class);
        } catch (Throwable $exception) {
            throw new ArgumentResolutionException(
                sprintf(
                    'Failed to resolve action dependency "%s".',
                    $class
                ),
                0,
                $exception
            );
        }
    }

    private function convert(
        string $value,
        ?string $type,
        string $name
    ): string|int|float|bool {
        return match ($type) {
            null, 'mixed', 'string' => $value,
            'int' => $this->integer($value, $name),
            'float' => $this->floating($value, $name),
            'bool' => $this->boolean($value, $name),
            default => throw new ArgumentResolutionException(
                sprintf(
                    'Unsupported route parameter type for "$%s".',
                    $name
                )
            ),
        };
    }

    private function integer(
        string $value,
        string $name
    ): int {
        if (
            preg_match(
                '/^-?(?:0|[1-9][0-9]*)$/D',
                $value
            ) !== 1
        ) {
            throw $this->invalidValue($name);
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($result === false) {
            throw $this->invalidValue($name);
        }

        return $result;
    }

    private function floating(
        string $value,
        string $name
    ): float {
        if (
            trim($value) !== $value
            || !is_numeric($value)
        ) {
            throw $this->invalidValue($name);
        }

        $result = (float) $value;

        if (!is_finite($result)) {
            throw $this->invalidValue($name);
        }

        return $result;
    }

    private function boolean(
        string $value,
        string $name
    ): bool {
        return match (strtolower($value)) {
            'true', '1' => true,
            'false', '0' => false,
            default => throw $this->invalidValue($name),
        };
    }

    private function invalidValue(
        string $name
    ): HttpException {
        return new HttpException(
            400,
            sprintf(
                'Invalid value for route parameter "%s".',
                $name
            )
        );
    }
}
