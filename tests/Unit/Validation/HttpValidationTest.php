<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Validation;

use Careminate\Http\ResponseFactory;
use Careminate\Validation\ErrorBag;
use Careminate\Validation\Exception\ValidationException;
use Careminate\Validation\Http\RequestValidator;
use Careminate\Validation\Http\ValidationResponse;
use Careminate\Validation\Rules;
use Careminate\Validation\Validator;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class HttpValidationTest extends TestCase
{
    public function testValidationResponse(): void
    {
        $factory = new Psr17Factory();
        $response = ValidationResponse::render(new ValidationException(new ErrorBag(['email' => ['Invalid email.']])), new ResponseFactory($factory, $factory));
        self::assertSame(422, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        self::assertJsonStringEqualsJsonString('{"message":"The supplied data is invalid.","errors":{"email":["Invalid email."]}}', (string) $response->getBody());
    }

    public function testValidatesParsedBodyOnly(): void
    {
        $request = new Psr17Factory()->createServerRequest('POST', '/users?admin=true')->withParsedBody(['name' => 'Example', 'admin' => true]);
        self::assertSame(['name' => 'Example'], new RequestValidator(new Validator())->body($request, ['name' => [Rules::required(), Rules::string()]]));
    }

    public function testRejectsObjectParsedBody(): void
    {
        $request = new Psr17Factory()->createServerRequest('POST', '/users')->withParsedBody((object) ['name' => 'Example']);
        $this->expectException(ValidationException::class);
        new RequestValidator(new Validator())->body($request, ['name' => [Rules::required()]]);
    }
}
