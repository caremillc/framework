<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Validation;

use Careminate\Validation\CallbackRule;
use Careminate\Validation\Exception\ValidationException;
use Careminate\Validation\Rules;
use Careminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRejectsMissingRequiredField(): void
    {
        $result = new Validator()->validate([], ['name' => [Rules::required()]]);
        self::assertTrue($result->fails());
        self::assertTrue($result->errors()->has('name'));
    }

    public function testOptionalMissingFieldIsExcluded(): void
    {
        self::assertSame([], new Validator()->validateOrFail([], ['name' => [Rules::string()]]));
    }

    public function testNullableFieldIsPreserved(): void
    {
        self::assertSame(['name' => null], new Validator()->validateOrFail(['name' => null], ['name' => [Rules::nullable(), Rules::string()]]));
    }

    public function testRequiredTakesPrecedenceOverNullable(): void
    {
        self::assertTrue(new Validator()->validate(['name' => null], ['name' => [Rules::nullable(), Rules::required()]])->fails());
    }

    public function testNullRequiresExplicitPermission(): void
    {
        self::assertTrue(new Validator()->validate(['name' => null], ['name' => [Rules::string()]])->fails());
    }

    public function testRequiredRejectsWhitespace(): void
    {
        self::assertTrue(new Validator()->validate(['name' => '  '], ['name' => [Rules::required()]])->fails());
    }

    public function testRequiredAcceptsZeroAndFalse(): void
    {
        $data = ['count' => 0, 'active' => false];
        self::assertSame($data, new Validator()->validateOrFail($data, ['count' => [Rules::required(), Rules::integer()], 'active' => [Rules::required(), Rules::boolean()]]));
    }

    public function testNestedOutputExcludesUnlistedSiblings(): void
    {
        $data = ['profile' => ['name' => 'Example', 'admin' => true], 'secret' => 'ignored'];
        self::assertSame(['profile' => ['name' => 'Example']], new Validator()->validateOrFail($data, ['profile' => [Rules::array()], 'profile.name' => [Rules::required(), Rules::string()]]));
    }

    public function testNestedMissingFieldFails(): void
    {
        self::assertTrue(new Validator()->validate(['profile' => 'invalid'], ['profile.name' => [Rules::required()]])->fails());
    }

    public function testCustomMessage(): void
    {
        $result = new Validator()->validate([], ['name' => [Rules::required()]], ['name.required' => 'Enter a name.']);
        self::assertSame('Enter a name.', $result->errors()->first('name'));
    }

    public function testFirstFailurePerFieldAndAllFields(): void
    {
        $result = new Validator()->validate(['name' => 123], ['name' => [Rules::string(), Rules::email()], 'age' => [Rules::required()]]);
        self::assertCount(1, $result->errors()->get('name'));
        self::assertCount(2, $result->errors()->all());
    }

    public function testFailedResultCannotReturnValidatedData(): void
    {
        $this->expectException(ValidationException::class);
        new Validator()->validateOrFail([], ['name' => [Rules::required()]]);
    }

    public function testCustomRule(): void
    {
        $rule = new CallbackRule('example', static fn (mixed $value, array $input): ?string => $value === 'ok' ? null : 'Invalid.');
        self::assertTrue(new Validator()->validate(['name' => 'ok'], ['name' => [$rule]])->passes());
        self::assertTrue(new Validator()->validate(['name' => 'bad'], ['name' => [$rule]])->fails());
    }

    public function testConfirmationUsesStrictEquality(): void
    {
        $rules = ['value' => [Rules::same('confirmation')]];
        self::assertTrue(new Validator()->validate(['value' => 1, 'confirmation' => '1'], $rules)->fails());
        self::assertSame(['value' => 1], new Validator()->validateOrFail(['value' => 1, 'confirmation' => 1], $rules));
    }
}
