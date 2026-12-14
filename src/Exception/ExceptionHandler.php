<?php

declare(strict_types=1);

namespace Careminate\Exception;

use Careminate\Authentication\Exception\AuthenticationException;
use Careminate\Authorization\Exception\AuthorizationException;
use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Exception\Contract\ExceptionReporterInterface;
use Careminate\Http\Exception\HttpExceptionInterface;
use Careminate\Http\ResponseFactory;
use Careminate\RateLimiting\Exception\RateLimitExceededException;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Careminate\Security\Csrf\Exception\CsrfTokenMismatchException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class ExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(
        private readonly ResponseFactory $responses,
        private readonly ExceptionReporterInterface $reporter,
        private readonly RepositoryInterface $config
    ) {
    }

    public function report(Throwable $exception): void
    {
        if ($this->statusCode($exception) < 500) {
            return;
        }

        try {
            $this->reporter->report($exception);
        } catch (Throwable) {
            // Reporting failures must not prevent error rendering.
        }
    }

    public function handle(
        Throwable $exception,
        ?ServerRequestInterface $request = null
    ): ResponseInterface {
        $this->report($exception);

        return $this->render(
            $exception,
            $request
        );
    }

    public function render(
        Throwable $exception,
        ?ServerRequestInterface $request = null
    ): ResponseInterface {

        if ($exception instanceof RateLimitExceededException) {
            return $this->responses->json(
                ['message' => 'Too many requests.'],
                429
            )->withHeader(
                'Retry-After',
                (string) $exception->result->retryAfter
            )->withHeader(
                'Cache-Control',
                'no-store'
            );
        }

        $status = $this->statusCode($exception);

        $reason = $this->responses
            ->create($status)
            ->getReasonPhrase();

        if ($reason === '') {
            $reason = $status >= 500
                ? 'Server Error'
                : 'Client Error';
        }

        $message = sprintf(
            '%d %s',
            $status,
            $reason
        );

        $debug = $this->config->get(
            'app.debug',
            false
        ) === true;

        if ($this->prefersJson($request)) {
            $data = [
                'status' => $status,
                'message' => $message,
            ];

            if ($debug) {
                $data['exception'] = $exception::class;

                $data['detail'] = $exception->getMessage();
            }

            $response = $this->responses->json(
                $data,
                $status
            );
        } else {
            if ($debug) {
                $message .= sprintf(
                    "\n%s: %s",
                    $exception::class,
                    $exception->getMessage()
                );
            }

            $response = $this->responses->text(
                $message,
                $status
            );
        }

        foreach (
            $this->headers($exception) as $name => $value
        ) {
            $response = $response->withHeader(
                $name,
                $value
            );
        }

        return $response
            ->withHeader(
                'Cache-Control',
                'no-store'
            )
            ->withHeader(
                'X-Content-Type-Options',
                'nosniff'
            )
            ->withAddedHeader(
                'Vary',
                'Accept'
            );
    }

    private function statusCode(
        Throwable $exception
    ): int {

        if ($exception instanceof AuthenticationException) {
            return 401;
        }
        if ($exception instanceof RouteNotFoundException) {
            return 404;
        }

        if ($exception instanceof AuthorizationException) {
            return 403;
        }
        if ($exception instanceof CsrfTokenMismatchException) {
            return 403;
        }

        if ($exception instanceof MethodNotAllowedException) {
            return 405;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->statusCode();

            if ($status >= 400 && $status <= 599) {
                return $status;
            }
        }

        if ($exception instanceof RateLimitExceededException) {
            return 429;
        }

        return 500;
    }

    /**
     * @return array<string, string>
     */
    private function headers(
        Throwable $exception
    ): array {
        if ($exception instanceof MethodNotAllowedException) {
            return [
                'Allow' => implode(
                    ', ',
                    $exception->allowedMethods()
                ),
            ];
        }

        if (!$exception instanceof HttpExceptionInterface) {
            return [];
        }

        $headers = [];

        foreach ($exception->headers() as $name => $value) {
            if (
                in_array(
                    strtolower($name),
                    [
                        'allow',
                        'retry-after',
                        'www-authenticate',
                    ],
                    true
                )
            ) {
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    private function prefersJson(
        ?ServerRequestInterface $request
    ): bool {
        if ($request === null) {
            return false;
        }

        $accept = $request->getHeaderLine('Accept');

        if (trim($accept) === '') {
            return false;
        }

        $jsonQuality = -1.0;
        $textQuality = -1.0;

        $jsonSpecificity = -1;
        $textSpecificity = -1;

        foreach (explode(',', $accept) as $entry) {
            $parts = explode(';', $entry);

            $mediaType = strtolower(
                trim($parts[0])
            );
            $parts = array_slice($parts, 1);

            $quality = 1.0;
            $quality = 1.0;

            foreach ($parts as $parameter) {
                $parameter = trim($parameter);

                if (
                    preg_match(
                        '/^q\s*=\s*(.*)$/iD',
                        $parameter,
                        $matches
                    ) !== 1
                ) {
                    continue;
                }

                $value = trim($matches[1]);

                $quality = preg_match(
                    '/^(?:0(?:.[0-9]{0,3})?|1(?:.0{0,3})?)$/D',
                    $value
                ) === 1
                    ? (float) $value
                    : 0.0;
            }

            $jsonMatch = match ($mediaType) {
                'application/json' => 2,
                'application/' => 1,
                '/*' => 0,
                default => -1,
            };

            $textMatch = match ($mediaType) {
                'text/plain' => 2,
                'text/' => 1,
                '/*' => 0,
                default => -1,
            };

            if (
                $jsonMatch >= 0
                && (
                    $jsonMatch > $jsonSpecificity
                    || (
                        $jsonMatch === $jsonSpecificity
                        && $quality > $jsonQuality
                    )
                )
            ) {
                $jsonSpecificity = $jsonMatch;
                $jsonQuality = $quality;
            }

            if (
                $textMatch >= 0
                && (
                    $textMatch > $textSpecificity
                    || (
                        $textMatch === $textSpecificity
                        && $quality > $textQuality
                    )
                )
            ) {
                $textSpecificity = $textMatch;
                $textQuality = $quality;
            }
        }

        return $jsonQuality > 0.0
            && (
                $jsonQuality > $textQuality
                || (
                    $jsonQuality === $textQuality
                    && $jsonSpecificity > $textSpecificity
                )
            );
    }
}
