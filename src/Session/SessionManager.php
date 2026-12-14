<?php

declare(strict_types=1);

namespace Careminate\Session;

use Careminate\Session\Contract\SessionStoreInterface;

final readonly class SessionManager
{
    public function __construct(private SessionStoreInterface $store, private SessionOptions $options)
    {
    }
    public function start(?int $now = null): Session
    {
        $data = $this->store->start();
        try {
            return new Session($this->store, $data, $now ?? time(), $this->options);
        } catch (\Throwable $error) {
            $this->store->abort();
            throw $error;
        }
    }
}
