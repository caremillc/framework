<?php

declare(strict_types=1);

namespace Careminate\Testing\Http;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final readonly class TestResponse
{
    public function __construct(public ResponseInterface $response)
    {
    }
    public function status(): int
    {
        return $this->response->getStatusCode();
    }
    /** @return list<string> */
    public function header(string $name): array
    {
        return array_values($this->response->getHeader($name));
    }
    public function body(): string
    {
        $stream = $this->response->getBody();
        if (!$stream->isSeekable()) {
            throw new RuntimeException('Test response body must be seekable.');
        }
        $position = $stream->tell();
        try {
            $stream->rewind();
            return $stream->getContents();
        } finally {
            $stream->seek($position);
        }
    }
    public function json(): mixed
    {
        return json_decode($this->body(), true, 512, JSON_THROW_ON_ERROR);
    }
}
