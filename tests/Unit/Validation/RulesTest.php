<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Validation;

use Careminate\Validation\Contract\RuleInterface;
use Careminate\Validation\Rules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    /** @return iterable<string, array{RuleInterface, mixed, bool}> */
    public static function cases(): iterable
    {
        yield 'integer' => [Rules::integer(), 42, true];
        yield 'numeric string' => [Rules::integer(), '42', false];
        yield 'boolean' => [Rules::boolean(), false, true];
        yield 'boolean string' => [Rules::boolean(), 'false', false];
        yield 'number' => [Rules::numeric(), 1.5, true];
        yield 'infinite' => [Rules::numeric(), INF, false];
        yield 'string' => [Rules::string(), 'Example', true];
        yield 'invalid UTF8' => [Rules::string(), "\xff", false];
        yield 'array' => [Rules::array(), [], true];
        yield 'email' => [Rules::email(), 'example@example.com', true];
        yield 'invalid email' => [Rules::email(), 'example', false];
        yield 'url' => [Rules::url(), 'https://example.com', true];
        yield 'ftp' => [Rules::url(), 'ftp://example.com', false];
        yield 'unicode length' => [Rules::maxLength(1), 'é', true];
        yield 'too short' => [Rules::minLength(2), 'é', false];
        yield 'too long' => [Rules::maxLength(1), 'ab', false];
        yield 'range boundary' => [Rules::between(1, 5), 5, true];
        yield 'range outside' => [Rules::between(1, 5), 6, false];
        yield 'strict allowed' => [Rules::in([1]), '1', false];
        yield 'regex' => [Rules::regex('/\A[A-Z]+\z/D'), 'ABC', true];
        yield 'regex failure' => [Rules::regex('/\A[A-Z]+\z/D'), 'abc', false];
    }

    #[DataProvider('cases')]
    public function testRule(RuleInterface $rule, mixed $value, bool $passes): void
    {
        self::assertSame($passes, $rule->validate($value, []) === null);
    }
}
