<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\AttributeBag;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Model;

/**
 * @phpstan-import-type Attributes from AttributeBag
 */
final class ModelEvent
{
    private bool $cancelled = false;

    /**
     * @param Attributes $original
     * @param Attributes $dirty
     */
    public function __construct(
        public readonly ModelEventType $type,
        public readonly Model $model,
        public readonly ConnectionInterface $connection,
        private readonly array $original,
        private readonly array $dirty
    ) {
    }

    public static function capture(
        ModelEventType $type,
        Model $model,
        ConnectionInterface $connection
    ): self {
        return new self(
            $type,
            $model,
            $connection,
            $model->getOriginal(),
            $model->getDirty()
        );
    }

    /**
     * @return Attributes
     */
    public function original(): array
    {
        return $this->original;
    }

    /**
     * @return Attributes
     */
    public function dirty(): array
    {
        return $this->dirty;
    }

    public function cancel(): void
    {
        if (!$this->type->isCancellable()) {
            throw new ModelEventException(
                'This model event cannot be cancelled.'
            );
        }

        $this->cancelled = true;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled;
    }
}
