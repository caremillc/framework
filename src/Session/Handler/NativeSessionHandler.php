<?php

declare(strict_types=1);

namespace Careminate\Session\Handler;

use Careminate\Session\Contract\SessionStoreInterface;
use Careminate\Session\Exception\SessionException;
use Careminate\Session\SessionOptions;

final class NativeSessionHandler implements SessionStoreInterface
{
    private bool $open = false;
    public function __construct(private readonly SessionOptions $options)
    {
    }
    public function start(): array
    {
        if ($this->open || session_status() !== PHP_SESSION_NONE || headers_sent()) {
            throw new SessionException('Cannot start session.');
        }
        if (session_id('') === false || session_name($this->options->name) === false || !session_start([
            'use_strict_mode' => 1, 'use_only_cookies' => 1, 'use_cookies' => 1, 'use_trans_sid' => 0,
            'cookie_secure' => $this->options->secure ? 1 : 0, 'cookie_httponly' => 1,
            'cookie_samesite' => 'Lax', 'cookie_path' => '/', 'cookie_domain' => '', 'cookie_lifetime' => 0,
            'cache_limiter' => '', 'gc_maxlifetime' => $this->options->absoluteSeconds,
        ])) {
            throw new SessionException('Session start failed.');
        }
        $this->open = true;
        $data = [];
        foreach ($_SESSION as $key => $value) {
            if (is_string($key)) {
                $data[$key] = $value;
            }
        }
        return $data;
    }
    public function regenerate(): void
    {
        $this->assertOpen();
        // Persist an empty old record before rotating; never retain old credentials.
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            throw new SessionException('Session rotation failed.');
        }
    }
    public function commit(array $data): void
    {
        $this->assertOpen();
        $_SESSION = $data;
        if (!session_write_close()) {
            throw new SessionException('Session write failed.');
        }
        $this->open = false;
        $_SESSION = [];
        session_id('');
    }
    public function abort(): void
    {
        if ($this->open) {
            session_abort();
            $this->open = false;
            $_SESSION = [];
            session_id('');
        }
    }
    private function assertOpen(): void
    {
        if (!$this->open || session_status() !== PHP_SESSION_ACTIVE) {
            throw new SessionException('Session is not active.');
        }
    }
}
