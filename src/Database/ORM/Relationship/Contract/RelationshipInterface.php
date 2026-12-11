<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship\Contract;

use Careminate\Database\ORM\Model;

interface RelationshipInterface
{
    /**
     * @return Model|list<Model>|null
     */
    public function get(): Model|array|null;

    public function first(): ?Model;

    public function exists(): bool;

    public function count(): int;

    /**
     * @return Model|list<Model>|null
     */
    public function reload(): Model|array|null;
}
