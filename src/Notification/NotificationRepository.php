<?php

declare(strict_types=1);

namespace Careminate\Notification;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Notification\Exception\NotificationException;

final readonly class NotificationRepository
{
    public function __construct(private ConnectionInterface $connection)
    {
    }
    public function store(Recipient $recipient, Notification $notification): void
    {
        $bindings = [$notification->identifier(), $recipient->identifier(), $notification->subject(), $notification->body(), time()];
        $sql = 'INSERT INTO careminate_notifications (id, recipient_id, subject, body, created_at) VALUES (?, ?, ?, ?, ?)';
        $sql .= match ($this->connection->driver()) {
            'sqlite' => ' ON CONFLICT (recipient_id, id) DO NOTHING',
            'mysql' => ' ON DUPLICATE KEY UPDATE id = id',
            default => throw new NotificationException('Unsupported notification database.'),
        };
        $this->connection->execute($sql, $bindings);
    }
    /** @return list<array<string,mixed>> */
    public function listing(Recipient $recipient, bool $unreadOnly = false, int $limit = 50): array
    {
        if ($limit < 1 || $limit > 100) {
            throw new NotificationException('Invalid notification limit.');
        }
        return $this->connection->select('SELECT id, subject, body, created_at, read_at FROM careminate_notifications WHERE recipient_id = ?'.($unreadOnly ? ' AND read_at IS NULL' : '').' ORDER BY created_at DESC, id DESC LIMIT '.$limit, [$recipient->identifier()]);
    }
    public function markRead(Recipient $recipient, string $id): bool
    {
        return $this->connection->execute('UPDATE careminate_notifications SET read_at = ? WHERE recipient_id = ? AND id = ? AND read_at IS NULL', [time(),$recipient->identifier(),$id]) === 1;
    }
    public function delete(Recipient $recipient, string $id): bool
    {
        return $this->connection->execute('DELETE FROM careminate_notifications WHERE recipient_id = ? AND id = ?', [$recipient->identifier(),$id]) === 1;
    }
}
