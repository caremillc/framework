<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware;

final readonly class RequestSizePolicy
{
    public function __construct(public int $maxBytes = 1048576)
    {
        if ($maxBytes < 1) {
            throw new \InvalidArgumentException('Request limit must be positive.');
        }
    }

    /** @param list<string> $lengths */
    public function rejection(array $lengths, ?int $size, bool $transferEncoding): ?int
    {
        if (($size !== null && $size < 0) || count($lengths) > 1 || ($lengths !== [] && $transferEncoding)) {
            return 400;
        }
        if ($lengths !== []) {
            $length = $lengths[0];
            if (preg_match('/\A[0-9]+\z/', $length) !== 1) {
                return 400;
            }
            $length = ltrim($length, '0');
            $length = $length === '' ? '0' : $length;
            $limit = (string) $this->maxBytes;
            if (strlen($length) > strlen($limit) || (strlen($length) === strlen($limit) && strcmp($length, $limit) > 0)) {
                return 413;
            }
            if ($size !== null && (int) $length !== $size) {
                return 400;
            }
        }
        if ($size === null) {
            return 411;
        }
        return $size > $this->maxBytes ? 413 : null;
    }
}
