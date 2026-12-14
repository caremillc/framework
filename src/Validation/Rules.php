<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Validation\Contract\RuleInterface;
use Closure;
use InvalidArgumentException;

final class Rules
{
    public static function required(): RuleInterface
    {
        return PresenceRule::Required;
    }
    public static function nullable(): RuleInterface
    {
        return PresenceRule::Nullable;
    }

    /** @param Closure(mixed): bool $predicate */
    private static function check(string $name, Closure $predicate, string $message): RuleInterface
    {
        return new CallbackRule($name, static fn (mixed $value, array $input): ?string => $predicate($value) ? null : $message);
    }

    public static function string(): RuleInterface
    {
        return self::check('string', static fn (mixed $v): bool => is_string($v) && preg_match('//u', $v) === 1, 'This field must be a valid UTF-8 string.');
    }
    public static function integer(): RuleInterface
    {
        return self::check('integer', is_int(...), 'This field must be an integer.');
    }
    public static function boolean(): RuleInterface
    {
        return self::check('boolean', is_bool(...), 'This field must be a boolean.');
    }
    public static function array(): RuleInterface
    {
        return self::check('array', is_array(...), 'This field must be an array.');
    }
    public static function numeric(): RuleInterface
    {
        return self::check('numeric', self::finite(...), 'This field must be a finite number.');
    }
    public static function email(): RuleInterface
    {
        return self::check('email', static fn (mixed $v): bool => is_string($v) && filter_var($v, FILTER_VALIDATE_EMAIL) !== false, 'This field must be a valid email address.');
    }
    public static function url(): RuleInterface
    {
        return self::check('url', static fn (mixed $v): bool => is_string($v) && filter_var($v, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($v, PHP_URL_SCHEME)), ['http', 'https'], true), 'This field must be a valid HTTP or HTTPS URL.');
    }

    private static function finite(mixed $v): bool
    {
        return is_int($v) || (is_float($v) && is_finite($v));
    }

    private static function length(mixed $v): ?int
    {
        if (!is_string($v)) {
            return null;
        }
        // Count Unicode code points without an mbstring dependency.
        $length = preg_match_all('/./us', $v);
        return $length === false ? null : $length;
    }

    public static function minLength(int $min): RuleInterface
    {
        if ($min < 0) {
            throw new InvalidArgumentException('Invalid minimum length.');
        }
        return self::check('min_length', static function (mixed $v) use ($min): bool {
            $length = self::length($v);
            return $length !== null && $length >= $min;
        }, 'This field is too short.');
    }

    public static function maxLength(int $max): RuleInterface
    {
        if ($max < 0) {
            throw new InvalidArgumentException('Invalid maximum length.');
        }
        return self::check('max_length', static function (mixed $v) use ($max): bool {
            $length = self::length($v);
            return $length !== null && $length <= $max;
        }, 'This field is too long.');
    }

    public static function between(int|float $min, int|float $max): RuleInterface
    {
        if (!is_finite($min) || !is_finite($max) || $min > $max) {
            throw new InvalidArgumentException('Invalid numeric range.');
        }
        return self::check('between', static fn (mixed $v): bool => (is_int($v) || (is_float($v) && is_finite($v))) && $v >= $min && $v <= $max, 'This field is outside the allowed range.');
    }

    /** @param list<string|int|float|bool> $allowed */
    public static function in(array $allowed): RuleInterface
    {
        return self::check('in', static fn (mixed $v): bool => in_array($v, $allowed, true), 'This field is not an allowed value.');
    }

    public static function regex(string $pattern): RuleInterface
    {
        if (@preg_match($pattern, '') === false) {
            throw new InvalidArgumentException('Invalid validation pattern.');
        }
        return self::check('regex', static fn (mixed $v): bool => is_string($v) && preg_match($pattern, $v) === 1, 'This field has an invalid format.');
    }

    public static function same(string $other): RuleInterface
    {
        InputPath::assertValid($other);
        return new CallbackRule('same', static function (mixed $v, array $input) use ($other): ?string {
            [$exists, $otherValue] = InputPath::read($input, $other);
            return $exists && $v === $otherValue ? null : 'This field does not match.';
        });
    }

    public static function confirmed(string $confirmationField): RuleInterface
    {
        return self::same($confirmationField);
    }
}
