<?php

declare(strict_types=1);

namespace Careminate\Notification;

use Careminate\Notification\Channel\ThrottledChannel;
use Careminate\Notification\Contract\ChannelInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Security\Communication\DeliveryThrottle;

final class NotificationManager
{
    /** @var array<string, ChannelInterface> */
    private array $channels = [];
    /** @param list<string>|null $allowed */
    public function __construct(private readonly ?array $allowed = null, private readonly ?DeliveryThrottle $throttle = null)
    {
    }
    public function register(string $name, ChannelInterface $channel): void
    {
        if (preg_match('/\A[a-z][a-z0-9_-]{0,31}\z/', $name) !== 1 || ($this->allowed !== null && !in_array($name, $this->allowed, true)) || isset($this->channels[$name])) {
            throw new NotificationException('Invalid or duplicate channel.');
        }
        $this->channels[$name] = $this->throttle === null ? $channel : new ThrottledChannel($channel, $this->throttle);
    }
    public function channel(string $name): ChannelInterface
    {
        return $this->channels[$name] ?? throw new NotificationException('Unknown notification channel.');
    }
    /**
     * @param list<string> $names
     *
     * @return array<string, ChannelInterface>
     */
    public function resolve(array $names): array
    {
        self::validateNames($names);
        $result = [];
        foreach ($names as $name) {
            if (isset($result[$name])) {
                throw new NotificationException('Duplicate notification channel.');
            }
            $result[$name] = $this->channel($name);
        }
        return $result;
    }

    /** @param array<array-key,mixed> $names */
    private static function validateNames(array $names): void
    {
        if (!array_is_list($names) || $names === [] || count($names) > 16) {
            throw new NotificationException('Invalid channel list.');
        }
        foreach ($names as $name) {
            if (!is_string($name) || preg_match('/\A[a-z][a-z0-9_-]{0,31}\z/', $name) !== 1) {
                throw new NotificationException('Invalid channel name.');
            }
        }
    }
}
