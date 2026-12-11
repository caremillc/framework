<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event\Contract;

use Careminate\Database\ORM\Event\ModelEvent;

interface ModelObserverInterface
{
    public function saving(ModelEvent $event): void;

    public function saved(ModelEvent $event): void;

    public function creating(ModelEvent $event): void;

    public function created(ModelEvent $event): void;

    public function updating(ModelEvent $event): void;

    public function updated(ModelEvent $event): void;

    public function deleting(ModelEvent $event): void;

    public function deleted(ModelEvent $event): void;

    public function retrieved(ModelEvent $event): void;

    public function restoring(ModelEvent $event): void;

    public function restored(ModelEvent $event): void;
}
