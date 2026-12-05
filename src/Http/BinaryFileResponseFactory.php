<?php

declare(strict_types=1);

namespace Careminate\Http;

use InvalidArgumentException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;

final class BinaryFileResponseFactory
{
    public function __construct(
        private readonly ResponseFactoryInterface $responses,
        private readonly StreamFactoryInterface $streams
    ) {
    }

    public function inline(
        string $path,
        string $contentType = 'application/octet-stream',
        ?string $filename = null
    ): ResponseInterface {
        return $this->create(
            $path,
            'inline',
            $contentType,
            $filename
        );
    }

    public function download(
        string $path,
        ?string $filename = null,
        string $contentType = 'application/octet-stream'
    ): ResponseInterface {
        return $this->create(
            $path,
            'attachment',
            $contentType,
            $filename
        );
    }

    private function create(
        string $path,
        string $disposition,
        string $contentType,
        ?string $filename
    ): ResponseInterface {
        $resolvedPath = realpath($path);

        if (
            $resolvedPath === false
            || !is_file($resolvedPath)
            || !is_readable($resolvedPath)
        ) {
            throw new RuntimeException(
                'Response file does not exist or is not readable.'
            );
        }

        if (
            preg_match(
                '~^[a-zA-Z0-9!#$&^_.+-]+/[a-zA-Z0-9!#$&^_.+-]+$~D',
                $contentType
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid binary response content type.'
            );
        }

        $filename ??= basename($resolvedPath);

        $contentDisposition = $this->contentDisposition(
            $disposition,
            $filename
        );

        $response = $this->responses
            ->createResponse(200)
            ->withHeader('Content-Type', $contentType)
            ->withHeader(
                'Content-Disposition',
                $contentDisposition
            )
            ->withHeader(
                'X-Content-Type-Options',
                'nosniff'
            )
            ->withHeader(
                'Cache-Control',
                'private, no-store'
            );

        $stream = $this->streams->createStreamFromFile(
            $resolvedPath,
            'rb'
        );

        $size = $stream->getSize();

        if ($size !== null) {
            $response = $response->withHeader(
                'Content-Length',
                (string) $size
            );
        }

        return $response->withBody($stream);
    }

    private function contentDisposition(
        string $disposition,
        string $filename
    ): string {
        if (
            trim($filename) === ''
            || in_array($filename, ['.', '..'], true)
            || strlen($filename) > 255
            || preg_match('//u', $filename) !== 1
            || preg_match(
                '~[\x00-\x1F\x7F/\\\\]~',
                $filename
            ) !== 0
        ) {
            throw new InvalidArgumentException(
                'Invalid response filename.'
            );
        }

        $fallback = preg_replace(
            '/[^a-zA-Z0-9._ -]/',
            '_',
            $filename
        );

        if ($fallback === null) {
            throw new RuntimeException(
                'Failed to normalize response filename.'
            );
        }

        $fallback = trim($fallback);

        if (
            $fallback === ''
            || in_array($fallback, ['.', '..'], true)
        ) {
            $fallback = 'download';
        }

        return sprintf(
            "%s; filename=\"%s\"; filename*=UTF-8''%s",
            $disposition,
            $fallback,
            rawurlencode($filename)
        );
    }
}
