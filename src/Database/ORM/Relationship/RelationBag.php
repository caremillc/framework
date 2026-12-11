<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Relationship\Exception\RelationshipException;

/**
 * @phpstan-type RelationValue Model|list<Model>|null
 */
final class RelationBag
{
    /**
     * @var array<string, RelationValue>
     */
    private array $relations = [];

    public function has(
        string $name
    ): bool {
        return array_key_exists(
            $name,
            $this->relations
        );
    }

    /**
     * @return RelationValue
     */
    public function get(
        string $name
    ): Model|array|null {
        if (!$this->has($name)) {
            throw new RelationshipException(
                'Relationship has not been loaded: '
                . $name
            );
        }

        return $this->relations[$name];
    }

    /**
     * @param RelationValue $value
     */
    public function set(
        string $name,
        Model|array|null $value
    ): void {
        $this->relations[$name] = $value;
    }

    public function forget(
        string $name
    ): void {
        unset($this->relations[$name]);
    }

    public function clear(): void
    {
        $this->relations = [];
    }

    /**
     * @return array<string, RelationValue>
     */
    public function all(): array
    {
        return $this->relations;
    }
}
