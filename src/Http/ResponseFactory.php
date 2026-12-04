<?php

declare(strict_types=1);

namespace Careminate\Http;

use InvalidArgumentException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class ResponseFactory
{
    public function __construct(
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams
    ) {
    }

    /**
     * Create an empty HTTP response.
     */
    public function create(
        int $status = 200
    ): ResponseInterface {
        return $this->responses->createResponse($status);
    }

    /**
     * Create a plain-text response.
     */
    public function text(
        string $content,
        int $status = 200
    ): ResponseInterface {
        return $this->create($status)
            ->withHeader(
                'Content-Type',
                'text/plain; charset=UTF-8'
            )
            ->withBody(
                $this->streams->createStream($content)
            );
    }

    /**
     * Create an HTML response.
     */
    public function html(
        string $content,
        int $status = 200
    ): ResponseInterface {
        return $this->create($status)
            ->withHeader(
                'Content-Type',
                'text/html; charset=UTF-8'
            )
            ->withBody(
                $this->streams->createStream($content)
            );
    }

    /**
     * Create a JSON response.
     *
     * @throws \JsonException
     */
    public function json(
        mixed $data,
        int $status = 200
    ): ResponseInterface {
        $content = json_encode(
            $data,
            JSON_THROW_ON_ERROR
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
        );

        return $this->create($status)
            ->withHeader(
                'Content-Type',
                'application/json'
            )
            ->withBody(
                $this->streams->createStream($content)
            );
    }

    /**
     * Create an HTTP redirect response.
     */
    public function redirect(
        string $location,
        int $status = 302
    ): ResponseInterface {
        if (!in_array(
            $status,
            [301, 302, 303, 307, 308],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid HTTP redirect status code.'
            );
        }

        if (trim($location) === '') {
            throw new InvalidArgumentException(
                'Redirect location cannot be empty.'
            );
        }

        return $this->create($status)
            ->withHeader('Location', $location);
    }

    /**
     * Create an empty 204 response.
     */
    public function noContent(): ResponseInterface
    {
        return $this->create(204);
    }
}
