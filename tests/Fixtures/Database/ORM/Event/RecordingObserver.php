<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM\Event;

use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelEventType;
use Careminate\Database\ORM\Event\ModelObserver;

final class RecordingObserver extends ModelObserver
{
    /**
     * @var list<ModelEvent>
     */
    private array $events = [];

    public ?ModelEventType $cancelOn = null;

    /**
     * @return list<ModelEvent>
     */
    public function events(): array
    {
        return $this->events;
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_map(
            static fn (ModelEvent $event): string =>
                $event->type->value,
            $this->events
        );
    }

    public function reset(): void
    {
        $this->events = [];
    }

    public function saving(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function saved(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function creating(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function created(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function updating(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function updated(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function deleting(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function deleted(ModelEvent $event): void
    {
        $this->record($event);
    }

    public function retrieved(ModelEvent $event): void
    {
        $this->record($event);
    }

    private function record(ModelEvent $event): void
    {
        $this->events[] = $event;

        if ($event->type === $this->cancelOn) {
            $event->cancel();
        }
    }
}
