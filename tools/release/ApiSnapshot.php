<?php

declare(strict_types=1);

namespace Careminate\ReleaseTools;

use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use RuntimeException;

/**
 * Conservative API freeze, not an automatic semantic compatibility verdict.
 * Only reflected public/protected declarations are included; PHPDoc and behavior are not.
 */
final class ApiSnapshot
{
    /** @param list<class-string> $names @return array<string, mixed> */
    public static function capture(array $names): array
    {
        $symbols = [];
        sort($names, SORT_STRING);
        foreach (array_unique($names) as $name) {
            $reflection = new ReflectionClass($name);
            $methods = [];
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED) as $method) {
                $parameters = [];
                foreach ($method->getParameters() as $parameter) {
                    $parameters[] = self::parameter($parameter);
                }
                $methods[$method->getName()] = [
                    'declared_by' => $method->getDeclaringClass()->getName(),
                    'visibility' => $method->isPublic() ? 'public' : 'protected',
                    'static' => $method->isStatic(),
                    'final' => $method->isFinal(),
                    'abstract' => $method->isAbstract(),
                    'returns_reference' => $method->returnsReference(),
                    'return_type' => self::type($method->getReturnType()),
                    'parameters' => $parameters,
                ];
            }
            ksort($methods, SORT_STRING);
            $properties = [];
            foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC | \ReflectionProperty::IS_PROTECTED) as $property) {
                $properties[$property->getName()] = [
                    'declared_by' => $property->getDeclaringClass()->getName(),
                    'visibility' => $property->isPublic() ? 'public' : 'protected',
                    'final' => $property->isFinal(),
                    'abstract' => $property->isAbstract(),
                    'virtual' => $property->isVirtual(),
                    'static' => $property->isStatic(),
                    'readonly' => $property->isReadOnly(),
                    'private_set' => $property->isPrivateSet(),
                    'protected_set' => $property->isProtectedSet(),
                    'type' => self::type($property->getType()),
                    'has_default' => $property->hasDefaultValue(),
                    'default' => $property->hasDefaultValue() ? self::value($property->getDefaultValue()) : null,
                ];
            }
            ksort($properties, SORT_STRING);
            $constants = [];
            foreach ($reflection->getReflectionConstants(\ReflectionClassConstant::IS_PUBLIC | \ReflectionClassConstant::IS_PROTECTED) as $constant) {
                $constants[$constant->getName()] = [
                    'declared_by' => $constant->getDeclaringClass()->getName(),
                    'visibility' => $constant->isPublic() ? 'public' : 'protected',
                    'final' => $constant->isFinal(),
                    'type' => self::type($constant->getType()),
                    'value' => self::value($constant->getValue()),
                ];
            }
            ksort($constants, SORT_STRING);
            $interfaces = $reflection->getInterfaceNames();
            sort($interfaces, SORT_STRING);
            $parent = $reflection->getParentClass();
            $symbols[$reflection->getName()] = [
                'kind' => $reflection->isInterface() ? 'interface' : 'class',
                'parent' => $parent === false ? null : $parent->getName(),
                'interfaces' => $interfaces,
                'final' => $reflection->isFinal(),
                'abstract' => $reflection->isAbstract(),
                'readonly' => $reflection->isReadOnly(),
                'methods' => $methods,
                'properties' => $properties,
                'constants' => $constants,
            ];
        }

        return ['schema' => 1, 'symbols' => $symbols];
    }

    /** @return array<string, mixed> */
    private static function parameter(ReflectionParameter $parameter): array
    {
        $hasDefault = $parameter->isDefaultValueAvailable();
        $constant = $hasDefault && $parameter->isDefaultValueConstant()
            ? $parameter->getDefaultValueConstantName() : null;

        return [
            'name' => $parameter->getName(),
            'type' => self::type($parameter->getType()),
            'reference' => $parameter->isPassedByReference(),
            'variadic' => $parameter->isVariadic(),
            'optional' => $parameter->isOptional(),
            'has_default' => $hasDefault,
            'default_constant' => $constant,
            // Reflection can evaluate a trusted new-expression default.
            'default' => $hasDefault && $constant === null ? self::value($parameter->getDefaultValue()) : null,
        ];
    }

    private static function type(?ReflectionType $type): ?string
    {
        if ($type === null) {
            return null;
        }
        if ($type instanceof ReflectionNamedType) {
            $name = $type->getName();

            return $type->allowsNull() && !in_array($name, ['mixed', 'null'], true) ? '?'.$name : $name;
        }
        if ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
            $members = [];
            foreach ($type->getTypes() as $member) {
                $part = self::type($member);
                $members[] = $member instanceof ReflectionIntersectionType ? '('.$part.')' : (string) $part;
            }
            sort($members, SORT_STRING);

            return implode($type instanceof ReflectionUnionType ? '|' : '&', $members);
        }

        throw new RuntimeException('Unsupported reflection type.');
    }

    private static function value(mixed $value): mixed
    {
        if ($value === null || is_bool($value) || is_int($value)) {
            return $value;
        }
        if (is_string($value)) {
            return preg_match('//u', $value) === 1 ? $value : ['binary' => base64_encode($value)];
        }
        if (is_float($value)) {
            return is_finite($value) ? $value : ['non_finite_float' => (string) $value];
        }
        if (is_array($value)) {
            // Keep PHP key type and insertion order, without ambiguities in JSON object keys.
            $pairs = [];
            foreach ($value as $key => $item) {
                $pairs[] = [$key, self::value($item)];
            }

            return ['array' => $pairs];
        }
        if ($value instanceof \UnitEnum) {
            return ['enum' => $value::class, 'case' => $value->name];
        }
        if (is_object($value)) {
            // Do not dump instance members or serialize object state.
            return ['object_type' => $value::class];
        }

        throw new RuntimeException('Unsupported public API default.');
    }

    /** @param array<string,mixed> $snapshot */
    public static function encode(array $snapshot): string
    {
        return json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION)."\n";
    }

    /**
     * @param array<string,mixed> $expected
     * @param array<string,mixed> $actual
     * @return list<string>
     */
    public static function differences(array $expected, array $actual): array
    {
        $old = $expected['symbols'] ?? null;
        $new = $actual['symbols'] ?? null;
        if (($expected['schema'] ?? null) !== 1 || ($actual['schema'] ?? null) !== 1
            || !is_array($old) || !is_array($new) || $old === []) {
            throw new RuntimeException('Invalid or empty API baseline.');
        }
        $changes = [];
        foreach ($old as $name => $signature) {
            if (!array_key_exists($name, $new)) {
                $changes[] = 'Removed: '.$name;
            } elseif ($signature !== $new[$name]) {
                $changes[] = 'Changed: '.$name;
            }
        }
        foreach ($new as $name => $signature) {
            if (!array_key_exists($name, $old)) {
                $changes[] = 'Added: '.$name;
            }
        }

        sort($changes, SORT_STRING);

        return $changes;
    }
}
