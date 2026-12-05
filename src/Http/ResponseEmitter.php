<?php

declare(strict_types=1);

namespace Careminate\Http;

use Careminate\Http\Contract\HttpOutputInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Exception\ResponseEmissionException;
use Careminate\Http\Output\NativeHttpOutput;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Throwable;

final class ResponseEmitter implements ResponseEmitterInterface
{
    public function __construct(
        private readonly HttpOutputInterface $output =
        new NativeHttpOutput(),
        private readonly int $chunkSize = 8192
    ) {
        if ($chunkSize < 1) {
            throw new InvalidArgumentException(
                'Response emission chunk size must be positive.'
            );
        }
    }

    public function emit(
        ResponseInterface $response,
        bool $withoutBody = false
    ): void {
        try {
            $this->emitResponse(
                $response,
                $withoutBody
            );
        } catch (ResponseEmissionException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ResponseEmissionException(
                'Failed to emit HTTP response.',
                0,
                $exception
            );
        }
    }

    private function emitResponse(
        ResponseInterface $response,
        bool $withoutBody
    ): void {
        if ($this->output->headersSent()) {
            throw new ResponseEmissionException(
                'HTTP headers have already been sent.'
            );
        }

        if ($this->output->isClientDisconnected()) {
            return;
        }


        $status = $response->getStatusCode();

        $emitBody = !$withoutBody
            && $this->allowsBody($response);


        $response = $this->normalizeHeaders(
            $response,
            $emitBody
        );

        $body = $response->getBody();

        if ($emitBody) {
            $this->prepareBody($body);
        }

        $this->output->setStatusCode($status);

        $this->removeFramingHeaders();

        $this->emitHeaders($response);

        // Some native headers, such as Location,
        // can implicitly modify the response status.
        $this->output->setStatusCode($status);

        if (!$emitBody) {
            return;
        }

        $this->emitBody($body);
    }


    public function allowsBody(
        ResponseInterface $response
    ): bool {
        $status = $response->getStatusCode();

        return $status >= 200
            && !in_array(
                $status,
                [204, 205, 304],
                true
            );
    }


    private function normalizeHeaders(
        ResponseInterface $response,
        bool $emitBody
    ): ResponseInterface {
        $status = $response->getStatusCode();

        $hasTransferEncoding = $response->hasHeader(
            'Transfer-Encoding'
        );

        // HTTP transport framing belongs to the SAPI.
        $response = $response
            ->withoutHeader('Transfer-Encoding')
            ->withoutHeader('Trailer');

        if ($hasTransferEncoding) {
            $response = $response->withoutHeader(
                'Content-Length'
            );
        }

        if ($status < 200 || $status === 204) {
            return $response->withoutHeader(
                'Content-Length'
            );
        }

        if ($status === 205) {
            return $response->withHeader(
                'Content-Length',
                '0'
            );
        }

        if (!$response->hasHeader('Content-Length')) {
            return $response;
        }

        $values = $response->getHeader(
            'Content-Length'
        );

        if (
            count($values) !== 1
            || preg_match(
                '/^[0-9]+$/D',
                $values[0]
            ) !== 1
        ) {
            throw new ResponseEmissionException(
                'Invalid response Content-Length header.'
            );
        }

        // HEAD and 304 can carry representation metadata
        // even though their actual response body is empty.
        if (!$emitBody) {
            return $response;
        }

        $body = $response->getBody();

        // The remaining length of a non-seekable stream
        // cannot reliably be inferred from its total size.
        if (!$body->isSeekable()) {
            return $response->withoutHeader(
                'Content-Length'
            );
        }

        $size = $body->getSize();

        if ($size === null) {
            return $response->withoutHeader(
                'Content-Length'
            );
        }

        $declaredLength = ltrim($values[0], '0');

        if ($declaredLength === '') {
            $declaredLength = '0';
        }

        if ($declaredLength !== (string) $size) {
            throw new ResponseEmissionException(
                'Response Content-Length does not match body size.'
            );
        }

        return $response;
    }

    private function removeFramingHeaders(): void
    {
        $this->output->removeHeader(
            'Content-Length'
        );

        $this->output->removeHeader(
            'Transfer-Encoding'
        );

        $this->output->removeHeader(
            'Trailer'
        );
    }

    private function emitHeaders(
        ResponseInterface $response
    ): void {
        foreach ($response->getHeaders() as $name => $values) {
            $name = (string) $name;

            $replace = strtolower($name) !== 'set-cookie';

            foreach ($values as $value) {
                $this->output->sendHeader(
                    $name,
                    $value,
                    $replace
                );

                $replace = false;
            }
        }
    }

    private function prepareBody(
        StreamInterface $body
    ): void {
        if (!$body->isReadable()) {
            throw new ResponseEmissionException(
                'Response body stream is not readable.'
            );
        }

        if ($body->isSeekable()) {
            $body->rewind();
        }
    }

    private function emitBody(
        StreamInterface $body
    ): void {
        while (true) {
            if ($this->output->isClientDisconnected()) {
                return;
            }

            $chunk = $body->read(
                $this->chunkSize
            );

            if ($chunk !== '') {
                $this->output->write($chunk);

                continue;
            }

            if ($body->eof()) {
                return;
            }

            throw new ResponseEmissionException(
                'Response body stream stalled before reaching EOF.'
            );
        }
    }
}
