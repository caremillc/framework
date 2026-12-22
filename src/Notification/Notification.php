<?php

declare(strict_types=1);

namespace Careminate\Notification;

use Careminate\Notification\Contract\NotificationInterface;
use Careminate\Notification\Exception\NotificationException;

final readonly class Notification implements NotificationInterface
{
    private string $id;
    public function __construct(private string $title, private string $message, ?string $id = null)
    {
        $this->id = $id ?? bin2hex(random_bytes(16));
        if (preg_match('/\A[0-9a-f]{32}\z/', $this->id) !== 1 || $title === '' || strlen($title) > 200 || strlen($message) > 16000 || preg_match('/[\x00-\x1f\x7f]/', $title) === 1 || preg_match('//u', $title) !== 1 || preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $title) !== 0 || preg_match('//u', $message) !== 1) {
            throw new NotificationException('Invalid notification.');
        }
    }
    public function identifier(): string
    {
        return $this->id;
    }
    public function subject(): string
    {
        return $this->title;
    }
    public function body(): string
    {
        return $this->message;
    }
}
