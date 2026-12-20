<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

use Careminate\Scheduling\Exception\SchedulingException;
use Cron\CronExpression;
use DateTimeImmutable;
use DateTimeZone;

final readonly class Frequency
{
    private CronExpression $cron;
    public DateTimeZone $timezone;
    public function __construct(public string $expression, string $timezone = 'UTC')
    {
        try {
            $this->cron = new CronExpression($expression);
            $this->timezone = new DateTimeZone($timezone);
        } catch (\Exception) {
            throw new SchedulingException('Invalid schedule frequency or timezone.');
        }
    }
    public static function everyMinute(): self
    {
        return new self('* * * * *');
    }
    public static function hourly(string $timezone = 'UTC'): self
    {
        return new self('0 * * * *', $timezone);
    }
    public static function dailyAt(int $hour, int $minute = 0, string $timezone = 'UTC'): self
    {
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            throw new SchedulingException('Invalid daily time.');
        }
        return new self(sprintf('%d %d * * *', $minute, $hour), $timezone);
    }
    public function isDue(DateTimeImmutable $now): bool
    {
        return $this->cron->isDue($now, $this->timezone->getName());
    }
}
