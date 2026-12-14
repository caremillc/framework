<?php

declare(strict_types=1);

namespace Careminate\Validation\Http;

use Careminate\Http\ResponseFactory;
use Careminate\Validation\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface;

final class ValidationResponse
{
    public static function render(ValidationException $exception, ResponseFactory $responses): ResponseInterface
    {
        return $responses->json([
            'message' => $exception->getMessage(),
            'errors' => $exception->errors->all(),
        ], 422)->withHeader('Cache-Control', 'no-store')->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
