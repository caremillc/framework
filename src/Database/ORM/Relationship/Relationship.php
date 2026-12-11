<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Relationship\Contract\RelationshipInterface;

final class Relationship implements RelationshipInterface
{
    public function __construct(
        private readonly RelationManager $manager,
        private readonly Model $parent,
        private readonly string $name
    ) {
    }

    /**
     * @return Model|list<Model>|null
     */
    public function get(): Model|array|null
    {
        return $this->manager->load(
            $this->parent,
            $this->name
        );
    }

    public function first(): ?Model
    {
        $value = $this->get();

        return is_array($value)
            ? ($value[0] ?? null)
            : $value;
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function count(): int
    {
        $value = $this->get();

        if (is_array($value)) {
            return count($value);
        }

        return $value === null ? 0 : 1;
    }

    /**
     * @return Model|list<Model>|null
     */
    public function reload(): Model|array|null
    {
        return $this->manager->reload(
            $this->parent,
            $this->name
        );
    }
}
