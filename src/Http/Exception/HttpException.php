<?php

declare(strict_types=1);

namespace Careminate\Http\Exception;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

class HttpException extends RuntimeException implements
    HttpExceptionInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $status,
        string $message = '',
        private readonly array $headers = [],
        ?Throwable $previous = null
    ) {
        if ($status < 400 || $status > 599) {
            throw new InvalidArgumentException(
                'HTTP exception status must be between 400 and 599.'
            );
        }

        foreach ($headers as $name => $value) {
            if (
                preg_match(
                    "/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/D",
                    $name
                ) !== 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid HTTP exception header name.'
                );
            }

            if (
                preg_match(
                    '/[\x00-\x08\x0A-\x1F\x7F]/',
                    $value
                ) !== 0
            ) {
                throw new InvalidArgumentException(
                    'Invalid HTTP exception header value.'
                );
            }
        }

        parent::__construct(
            $message,
            $status,
            $previous
        );
    }

    public function statusCode(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }
}
