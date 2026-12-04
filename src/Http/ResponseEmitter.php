<?php

declare(strict_types=1);

namespace Careminate\Http;

use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Exception\ResponseEmissionException;
use Psr\Http\Message\ResponseInterface;

final class ResponseEmitter implements ResponseEmitterInterface
{
    public function emit(
        ResponseInterface $response,
        bool $withoutBody = false
    ): void {
        if (headers_sent($file, $line)) {
            throw new ResponseEmissionException(
                sprintf(
                    'HTTP headers have already been sent in "%s" on line %d.',
                    $file,
                    $line
                )
            );
        }

        $status = $response->getStatusCode();

        http_response_code($status);

        foreach ($response->getHeaders() as $name => $values) {
            $name = (string) $name;

            $replace = strtolower($name) !== 'set-cookie';

            foreach ($values as $value) {
                header(
                    $name . ': ' . $value,
                    $replace
                );

                $replace = false;
            }
        }

        // Preserve the explicit response status.
        http_response_code($status);

        if ($withoutBody || !$this->allowsBody($response)) {
            return;
        }

        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        while (true) {
            $chunk = $body->read(8192);

            if ($chunk !== '') {
                echo $chunk;

                continue;
            }

            if ($body->eof()) {
                break;
            }

            throw new ResponseEmissionException(
                'Unable to continue reading the response stream.'
            );
        }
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
}
